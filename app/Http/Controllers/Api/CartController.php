<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Item;
use App\Support\GuestCart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if ($missing = $this->missingGuestCart($request)) {
            return $missing;
        }

        $cartItems = GuestCart::items($request)->get();

        $items = $cartItems->map(fn (CartItem $cartItem) => [
            'id' => $cartItem->id,
            'item_id' => $cartItem->item_id,
            'name' => $cartItem->item->name,
            'slug' => $cartItem->item->slug,
            'category' => $cartItem->item->category?->name,
            'image' => $cartItem->item->image_url ? asset('storage/' . $cartItem->item->image_url) : null,
            'price' => (float) $cartItem->item->effectivePrice(),
            'original_price' => $cartItem->item->isDiscounted() ? (float) $cartItem->item->selling_price : null,
            'quantity' => (int) $cartItem->quantity,
            'max' => $cartItem->item->maxPurchasableQuantity(),
            'is_purchasable' => $cartItem->item->isPurchasableOnline(),
            'subtotal' => round((float) $cartItem->item->effectivePrice() * $cartItem->quantity, 2),
        ])->values();

        $subtotal = $cartItems->sum(fn ($cartItem) => $cartItem->item->effectivePrice() * $cartItem->quantity);
        $totalQuantity = $cartItems->sum('quantity');

        return response()->json([
            'success' => true,
            'items' => $items,
            'subtotal' => round((float) $subtotal, 2),
            'total_quantity' => $totalQuantity,
            'count' => $totalQuantity,
        ]);
    }

    public function add(Request $request): JsonResponse
    {
        if ($missing = $this->missingGuestCart($request)) {
            return $missing;
        }

        $validated = $request->validate([
            'item_id' => 'required|exists:items,id',
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        $item = Item::findOrFail($validated['item_id']);

        if (! $item->isPurchasableOnline()) {
            return response()->json(['success' => false, 'message' => 'Item not available.'], 404);
        }

        $cartItem = GuestCart::items($request)->where('item_id', $validated['item_id'])->first();
        $existingQuantity = $cartItem?->quantity ?? 0;

        $max = $item->maxPurchasableQuantity();
        if ($max !== null && $max < ($existingQuantity + $validated['quantity'])) {
            return response()->json([
                'success' => false,
                'message' => $max > 0
                    ? 'Insufficient stock. Only ' . $max . ' available.'
                    : 'Item is out of stock.',
            ], 422);
        }

        if (($existingQuantity + $validated['quantity']) > 99) {
            return response()->json([
                'success' => false,
                'message' => 'You can add at most 99 of this item.',
            ], 422);
        }

        if ($cartItem) {
            $cartItem->update(['quantity' => $cartItem->quantity + $validated['quantity']]);
        } else {
            $user = GuestCart::user($request);
            $cartItem = CartItem::create([
                'user_id' => $user?->id,
                'session_id' => $user ? null : GuestCart::sessionId($request),
                'item_id' => $validated['item_id'],
                'quantity' => $validated['quantity'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Item added to cart.',
            'cart_count' => $this->cartCount($request),
            'cart_total' => $this->cartTotal($request),
            'cart_item' => $cartItem->fresh(),
        ]);
    }

    public function update(Request $request, CartItem $cartItem): JsonResponse
    {
        $this->authorizeCartAccess($request, $cartItem);

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        if (! $cartItem->item->isPurchasableOnline()) {
            return response()->json(['success' => false, 'message' => 'Item not available.'], 404);
        }

        $max = $cartItem->item->maxPurchasableQuantity();
        if ($max !== null && $max < $validated['quantity']) {
            return response()->json([
                'success' => false,
                'message' => $max > 0
                    ? 'Only ' . $max . ' available in stock.'
                    : 'Item is out of stock.',
            ], 422);
        }

        $cartItem->update(['quantity' => $validated['quantity']]);

        return response()->json([
            'success' => true,
            'message' => 'Cart updated.',
            'cart_count' => $this->cartCount($request),
            'cart_total' => $this->cartTotal($request),
        ]);
    }

    public function remove(Request $request, CartItem $cartItem): JsonResponse
    {
        $this->authorizeCartAccess($request, $cartItem);

        $cartItem->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart.',
            'cart_count' => $this->cartCount($request),
            'cart_total' => $this->cartTotal($request),
        ]);
    }

    private function authorizeCartAccess(Request $request, CartItem $cartItem): void
    {
        if (! GuestCart::owns($request, $cartItem)) {
            abort(403);
        }
    }

    private function missingGuestCart(Request $request): ?JsonResponse
    {
        if (GuestCart::user($request) || GuestCart::sessionId($request)) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'A guest cart id is required.',
        ], 422);
    }

    private function cartCount(Request $request): int
    {
        return (int) GuestCart::items($request)->sum('quantity');
    }

    private function cartTotal(Request $request): float
    {
        return round((float) GuestCart::items($request)
            ->get()
            ->sum(fn ($cartItem) => $cartItem->item->effectivePrice() * $cartItem->quantity), 2);
    }
}
