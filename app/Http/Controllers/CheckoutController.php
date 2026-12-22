<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\DeliveryLocation;
use App\Models\DeliverySetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentSettings;
use App\Models\BankAccount;
use App\Models\User;
use App\Events\OrderCreated;
use App\Notifications\NewOrderReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{

    public function index()
    {
        $cartItems = $this->getCartItems();
        $total = $cartItems->sum(function ($cartItem) {
            return $cartItem->item->effectivePrice() * $cartItem->quantity;
        });

        $paymentSettings = PaymentSettings::getActive();
        $bankAccounts = BankAccount::getActive();
        $deliveryLocations = DeliveryLocation::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $user = Auth::user();

        $totalQuantity = $cartItems->sum('quantity');
        $hasBulkyItem = $cartItems->contains(function ($cartItem) {
            return $cartItem->item->is_bulky;
        });
        $isBulkOrder = $hasBulkyItem;

        $deliverySettings = [
            'show_fee_selector' => DeliverySetting::showDeliveryFeeSelector(),
            'contact_message' => DeliverySetting::getContactAgentMessage(),
            'contact_phone' => DeliverySetting::getContactAgentPhone(),
            'contact_phones' => DeliverySetting::getContactAgentPhones(),
            'contact_whatsapp' => DeliverySetting::getContactAgentWhatsapp(),
            'contact_whatsapps' => DeliverySetting::getContactAgentWhatsapps(),
        ];

        return view('checkout.index', compact(
            'cartItems', 'total', 'paymentSettings', 'bankAccounts', 'deliveryLocations', 'user',
            'isBulkOrder', 'totalQuantity', 'deliverySettings'
        ));
    }

    public function placeOrder(Request $request)
    {
        if (Auth::check() && ! Auth::user()->hasVerifiedEmail()) {
            if ($request->expectsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => 'Please verify your email before placing an order.'], 403);
            }

            return redirect()->route('verification.notice');
        }

        $showFeeSelector = DeliverySetting::showDeliveryFeeSelector();

        $rules = [
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50',
            'customer_email' => 'nullable|email|max:255',
            'delivery_method' => 'required|in:pickup,delivery',
            'delivery_address' => 'required_if:delivery_method,delivery|nullable|string',
            'payment_method' => 'required|in:cash_on_delivery,bank_transfer',
            'bank_receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'notes' => 'nullable|string|max:1000',
            'save_account_details' => 'nullable|boolean',
        ];

        if ($showFeeSelector) {
            $rules['delivery_location_id'] = 'required_if:delivery_method,delivery|nullable|exists:delivery_locations,id';
        }

        $validated = $request->validate($rules);

        $cartItems = $this->getCartItems();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        // The cart may have been filled before the till sold the last pieces,
        // so re-check both availability and the quantity cap when ordering.
        if ($stockError = $this->stockError($cartItems)) {
            if ($request->expectsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $stockError], 422);
            }

            return redirect()->route('cart.index')->with('error', $stockError);
        }

        $deliveryFee = 0;
        $deliveryLocationId = null;
        $isBulkOrder = false;
        $deliveryFeeStatus = 'standard';

        $hasBulkyItem = $cartItems->contains(function ($cartItem) {
            return $cartItem->item->is_bulky;
        });
        $isBulkOrder = $hasBulkyItem;

        $showFeeSelector = DeliverySetting::showDeliveryFeeSelector();

        if ($validated['delivery_method'] === 'delivery' && !empty($validated['delivery_location_id'])) {
            $location = DeliveryLocation::active()->findOrFail($validated['delivery_location_id']);
            if ($isBulkOrder || !$showFeeSelector) {
                $deliveryFee = 0;
                $deliveryFeeStatus = 'pending_agent';
            } else {
                $deliveryFee = $location->cost;
                $deliveryFeeStatus = 'standard';
            }
            $deliveryLocationId = $location->id;
        } elseif ($validated['delivery_method'] === 'delivery' && !$showFeeSelector) {
            $deliveryFee = 0;
            $deliveryFeeStatus = 'pending_agent';
        }

        $subtotal = $cartItems->sum(function ($cartItem) {
            return $cartItem->item->effectivePrice() * $cartItem->quantity;
        });

        $order = DB::transaction(function () use ($request, $validated, $cartItems, $subtotal, $deliveryFee, $deliveryLocationId, $isBulkOrder, $deliveryFeeStatus) {
            $paymentReference = 'ORD-' . strtoupper(Str::random(10));

            $receiptPath = null;
            if ($request->hasFile('bank_receipt')) {
                $receiptPath = $request->file('bank_receipt')->store('receipts', 'local');
            }

            $paymentStatus = $validated['payment_method'] === 'bank_transfer' ? 'pending' : 'verified';

            $order = Order::create([
                'user_id' => Auth::id(),
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_email' => $validated['customer_email'] ?? null,
                'delivery_method' => $validated['delivery_method'],
                'delivery_address' => $validated['delivery_address'] ?? null,
                'delivery_location_id' => $deliveryLocationId,
                'payment_method' => $validated['payment_method'],
                'delivery_fee' => $deliveryFee,
                'is_bulk_order' => $isBulkOrder,
                'delivery_fee_status' => $deliveryFeeStatus,
                'status' => 'new',
                'total_amount' => $subtotal + $deliveryFee,
                'payment_status' => $paymentStatus,
                'payment_reference' => $paymentReference,
                'bank_receipt_path' => $receiptPath,
                'notes' => $validated['notes'] ?? null,
            ]);

            Payment::create([
                'order_id' => $order->id,
                'gateway' => $validated['payment_method'],
                'reference' => $paymentReference,
                'amount' => $order->total_amount,
                'status' => $paymentStatus === 'verified' ? 'success' : 'pending',
            ]);

            foreach ($cartItems as $cartItem) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'item_id' => $cartItem->item_id,
                    'quantity' => $cartItem->quantity,
                    'price_at_order' => $cartItem->item->effectivePrice(),
                ]);
            }

            return $order;
        });

        // Keep the customer's account in sync with the details they just used.
        // The email is intentionally left alone: it is the login identity and
        // may differ from the contact email used for this particular order.
        try {
            if (Auth::check() && $request->boolean('save_account_details')) {
                $updates = [
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                ];

                if (! empty($validated['delivery_address'])) {
                    $updates['address'] = $validated['delivery_address'];
                }

                Auth::user()->update($updates);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $this->clearCart();

        session()->push('guest_orders', $order->id);

        $this->alertStaffAboutNewOrder($order);

        try {
            broadcast(new OrderCreated($order));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->expectsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => $order->id,
            ]);
        }

        return redirect()->route('order.confirm', $order)->with('success', 'Order placed successfully!');
    }

    public function confirmation($id)
    {
        $order = Order::with(['items.item', 'payment', 'deliveryLocation', 'processor'])->findOrFail($id);

        $isOwner = Auth::check() && $order->user_id === Auth::id();
        $isGuestOrder = in_array($order->id, session('guest_orders', []));

        if (!$isOwner && !$isGuestOrder) {
            abort(403);
        }

        $paymentSettings = PaymentSettings::getActive();

        return view('checkout.confirmation', compact('order', 'paymentSettings'));
    }

    /**
     * Re-check stock when the order is placed: the cart may have been filled
     * before the till sold the last pieces.
     */
    private function stockError($cartItems): ?string
    {
        foreach ($cartItems as $cartItem) {
            $item = $cartItem->item;

            if (! $item->isPurchasableOnline()) {
                return "Item '{$item->name}' is no longer available. Please remove it from your cart.";
            }

            if ($cartItem->quantity > 99) {
                return "You can order at most 99 of '{$item->name}'. Please update your cart.";
            }

            $max = $item->maxPurchasableQuantity();
            if ($max !== null && $cartItem->quantity > $max) {
                return $max > 0
                    ? "Only {$max} of '{$item->name}' are available. Please update your cart."
                    : "Item '{$item->name}' is out of stock. Please remove it from your cart.";
            }
        }

        return null;
    }

    private function getCartItems()
    {
        $query = CartItem::with('item');

        if (Auth::check()) {
            $query->forUser(Auth::id());
        } else {
            $query->forSession($this->getSessionId());
        }

        return $query->get();
    }

    private function clearCart(): void
    {
        $query = CartItem::query();

        if (Auth::check()) {
            $query->forUser(Auth::id());
        } else {
            $query->forSession($this->getSessionId());
        }

        $query->delete();
    }

    /**
     * Push a device notification to every staff member who can action orders.
     * Sent immediately so it still rings when no queue worker is running.
     * Failures here must never break a completed checkout.
     */
    private function alertStaffAboutNewOrder(Order $order): void
    {
        try {
            $recipients = User::orderAlertRecipients();

            if ($recipients->isEmpty()) {
                return;
            }

            Notification::sendNow($recipients, new NewOrderReceived($order));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function getSessionId(): string
    {
        if (!session()->has('cart_session_id')) {
            session()->put('cart_session_id', session()->getId());
        }

        return session()->get('cart_session_id');
    }
}
