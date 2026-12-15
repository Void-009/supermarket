<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $permissions = [], string $email = 'staff@test.com'): User
    {
        return User::create([
            'name' => 'Staff',
            'email' => $email,
            'password' => bcrypt('Password123'),
            'role' => $role,
            'is_active' => true,
            'permissions' => $permissions,
        ]);
    }

    private function makeOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $user->id,
            'customer_name' => 'Amina Bello',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
            'status' => 'new',
            'total_amount' => 1250,
            'payment_status' => 'pending',
            'payment_reference' => 'ORD-NOTE-'.uniqid(),
            'delivery_fee' => 0,
            'delivery_fee_status' => 'standard',
        ], $overrides));
    }

    public function test_bell_lists_new_orders_payments_and_hides_what_the_staff_cannot_see(): void
    {
        $staff = $this->makeUser('admin', [
            'process_orders' => true,
            'manage_complaints' => true,
            'manage_chat' => true,
        ]);
        $customer = $this->makeUser('customer', [], 'customer@test.com');
        $customer->update(['name' => 'Umar']);

        $newOrder = $this->makeOrder($customer, [
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'ORD-NEW',
        ]);
        $awaitingPayment = $this->makeOrder($customer, [
            'customer_name' => 'Hauwa',
            'status' => 'delivered',
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending',
            'payment_reference' => 'ORD-PAY',
        ]);
        $cancelled = $this->makeOrder($customer, [
            'status' => 'cancelled',
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending',
            'payment_reference' => 'ORD-CANCEL',
        ]);

        OrderComplaint::create([
            'order_id' => $awaitingPayment->id,
            'user_id' => $customer->id,
            'subject' => 'Wrong item',
            'message' => 'The pack was open.',
            'status' => 'open',
        ]);

        $chat = Chat::create([
            'customer_id' => $customer->id,
            'status' => 'open',
        ]);
        ChatMessage::create([
            'chat_id' => $chat->id,
            'user_id' => $customer->id,
            'message' => 'Is my order on the way?',
            'is_read' => false,
        ]);

        $titles = collect($this->actingAs($staff)
            ->getJson(route('admin.notifications'))
            ->assertOk()
            ->json('items'))
            ->pluck('title');

        $this->assertTrue($titles->contains('New order #'.$newOrder->id));
        $this->assertTrue($titles->contains('Payment to verify #'.$awaitingPayment->id));
        $this->assertTrue($titles->contains('New complaint'));
        $this->assertTrue($titles->contains('Message from Umar'));
        $this->assertFalse($titles->contains('Payment to verify #'.$cancelled->id));
        $this->assertFalse($titles->contains('New order #'.$cancelled->id));
        $this->assertFalse($titles->contains('Payment to verify #'.$newOrder->id));
    }

    public function test_orders_are_hidden_without_process_orders_permission(): void
    {
        $staff = $this->makeUser('admin', ['manage_complaints' => true]);
        $this->makeOrder($staff);

        $titles = collect($this->actingAs($staff)
            ->getJson(route('admin.notifications'))
            ->assertOk()
            ->json('items'))
            ->pluck('title');

        $this->assertFalse($titles->contains(fn ($title) => str_starts_with($title, 'New order')));
    }

    public function test_layout_bell_opens_the_notification_list(): void
    {
        $staff = $this->makeUser('admin', ['process_orders' => true]);

        $html = $this->actingAs($staff)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('x-data="adminNotifications()"', $html);
        $this->assertStringContainsString('x-data="pushNotifyBtn()"', $html);
        $this->assertStringContainsString('fixed left-3 right-3 top-16', $html);
        $this->assertStringContainsString('playTone', $html);
        $this->assertStringContainsString(route('admin.notifications'), $html);
    }
}
