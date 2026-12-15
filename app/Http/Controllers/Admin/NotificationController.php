<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\Order;
use App\Models\OrderComplaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = collect();

        if ($user->hasPermission('process_orders')) {
            Order::query()
                ->where('status', 'new')
                ->latest()
                ->limit(10)
                ->get()
                ->each(function (Order $order) use ($items) {
                    $items->push($this->orderItem($order, 'order', 'New order #'.$order->id));
                });

            Order::query()
                ->where('payment_method', 'bank_transfer')
                ->where('payment_status', 'pending')
                ->whereNotIn('status', ['new', 'cancelled'])
                ->latest()
                ->limit(10)
                ->get()
                ->each(function (Order $order) use ($items) {
                    $items->push($this->orderItem($order, 'payment', 'Payment to verify #'.$order->id));
                });

            Order::query()
                ->where('delivery_fee_status', 'pending_agent')
                ->whereNotIn('status', ['new', 'cancelled'])
                ->latest()
                ->limit(10)
                ->get()
                ->each(function (Order $order) use ($items) {
                    $items->push($this->orderItem($order, 'delivery', 'Delivery fee to confirm #'.$order->id));
                });
        }

        if ($user->hasPermission('manage_complaints')) {
            OrderComplaint::query()
                ->with('order:id,customer_name')
                ->whereIn('status', ['open', 'in_progress'])
                ->latest()
                ->limit(8)
                ->get()
                ->each(function (OrderComplaint $complaint) use ($items) {
                    $who = $complaint->order->customer_name ?? 'A customer';
                    $items->push([
                        'type' => 'complaint',
                        'title' => $complaint->status === 'in_progress'
                            ? 'Complaint in progress'
                            : 'New complaint',
                        'body' => $who.' · '.$complaint->subject,
                        'url' => route('admin.complaints.show', $complaint),
                        'chat_id' => null,
                        'at' => $complaint->created_at,
                    ]);
                });
        }

        if ($user->hasPermission('manage_chat')) {
            Chat::query()
                ->with('customer:id,name')
                ->withMax('messages', 'created_at')
                ->where('status', 'open')
                ->whereHas('messages', function ($query) {
                    $query->where('is_read', false)
                        ->whereColumn('chat_messages.user_id', 'chats.customer_id');
                })
                ->latest()
                ->limit(8)
                ->get()
                ->each(function (Chat $chat) use ($items) {
                    $items->push([
                        'type' => 'chat',
                        'title' => 'Message from '.($chat->customer->name ?? 'a customer'),
                        'body' => 'Unread customer message',
                        'url' => null,
                        'chat_id' => $chat->id,
                        'at' => $chat->messages_max_created_at
                            ? Carbon::parse($chat->messages_max_created_at)
                            : $chat->created_at,
                    ]);
                });
        }

        $items = $items
            ->sortByDesc(fn (array $item) => $item['at'])
            ->take(15)
            ->values()
            ->map(function (array $item) {
                $at = $item['at'] instanceof Carbon ? $item['at'] : Carbon::parse($item['at']);
                $item['time'] = $at->diffForHumans();
                $item['at'] = $at->toIso8601String();

                return $item;
            });

        return response()->json([
            'count' => $items->count(),
            'items' => $items,
        ]);
    }

    private function orderItem(Order $order, string $type, string $title): array
    {
        $notes = [];
        if ($order->payment_method === 'bank_transfer' && $order->payment_status === 'pending') {
            $notes[] = 'bank transfer pending';
        }
        if ($order->delivery_fee_status === 'pending_agent') {
            $notes[] = 'delivery fee to confirm';
        }

        $body = $order->customer_name.' · ₦'.number_format((float) $order->total_amount, 2);
        if ($notes) {
            $body .= ' · '.implode(', ', $notes);
        }

        return [
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => route('admin.orders.show', $order),
            'chat_id' => null,
            'at' => $order->updated_at ?? $order->created_at,
        ];
    }
}
