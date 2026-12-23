<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

class OrderStatusUpdated extends Notification
{

    public function __construct(
        public Order $order,
        public string $oldStatus,
        public string $newStatus
    ) {}

    public function via(object $notifiable): array
    {
        return method_exists($notifiable, 'wantsPushNotifications') && $notifiable->wantsPushNotifications()
            ? [PushChannel::class]
            : [];
    }

    public function toPush(object $notifiable): array
    {
        $statusLabels = [
            'new' => 'New',
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'processing' => 'Being prepared',
            'paid' => 'Paid',
            'shipped' => 'On the way',
            'ready' => 'Ready for Delivery',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
        ];

        $label = $statusLabels[$this->newStatus] ?? ucfirst($this->newStatus);

        return [
            'title' => "Order #{$this->order->id} — {$label}",
            'body' => "Your order of ₦" . number_format($this->order->total_amount, 2) . " is now: {$label}.",
            'data' => [
                'url' => route('customer.orders.show', $this->order->id),
            ],
            'tag' => "order-{$this->order->id}",
            'renotify' => true,
            'actions' => [
                [
                    'action' => 'view',
                    'title' => 'View Order',
                ],
            ],
        ];
    }

}
