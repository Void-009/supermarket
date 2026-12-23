<?php

namespace Tests\Feature;

use App\Models\DevicePushToken;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusUpdated;
use App\Notifications\PushChannel;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevicePushTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_register_a_device_token(): void
    {
        $this->postJson('/push/device', [
            'token' => str_repeat('a', 32),
            'platform' => 'android',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_register_and_remove_a_device_token(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $token = str_repeat('b', 40);

        $this->actingAs($user)
            ->postJson('/push/device', [
                'token' => $token,
                'platform' => 'android',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('device_push_tokens', [
            'user_id' => $user->id,
            'platform' => 'android',
            'token_hash' => DevicePushToken::hashToken($token),
        ]);

        $this->actingAs($user)
            ->postJson('/push/device/unsubscribe', ['token' => $token])
            ->assertOk();

        $this->assertDatabaseMissing('device_push_tokens', [
            'token_hash' => DevicePushToken::hashToken($token),
        ]);
    }

    public function test_registering_the_same_token_reassigns_it_to_the_current_user(): void
    {
        $first = User::factory()->create(['role' => 'customer']);
        $second = User::factory()->create(['role' => 'customer']);
        $token = str_repeat('c', 40);

        $this->actingAs($first)->postJson('/push/device', [
            'token' => $token,
            'platform' => 'android',
        ])->assertOk();

        $this->actingAs($second)->postJson('/push/device', [
            'token' => $token,
            'platform' => 'android',
        ])->assertOk();

        $this->assertSame(1, DevicePushToken::count());
        $this->assertDatabaseHas('device_push_tokens', [
            'user_id' => $second->id,
            'token_hash' => DevicePushToken::hashToken($token),
        ]);
    }

    public function test_storefront_layout_loads_the_native_app_bridge(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('build/assets/app-', $html);
    }

    public function test_push_service_still_sends_when_a_user_only_has_a_device_token(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        DevicePushToken::create([
            'user_id' => $user->id,
            'platform' => 'android',
            'token' => str_repeat('d', 40),
            'token_hash' => DevicePushToken::hashToken(str_repeat('d', 40)),
        ]);

        app(PushNotificationService::class)->sendNotification(
            $user,
            'Order update',
            'Your order is ready',
            '/my/orders'
        );

        $this->assertDatabaseHas('device_push_tokens', [
            'user_id' => $user->id,
        ]);
    }

    public function test_order_status_notification_uses_push_channel_for_native_device_tokens(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        DevicePushToken::create([
            'user_id' => $user->id,
            'platform' => 'android',
            'token' => str_repeat('e', 40),
            'token_hash' => DevicePushToken::hashToken(str_repeat('e', 40)),
        ]);

        $order = new Order();
        $order->id = 42;
        $order->total_amount = 1500;

        $notification = new OrderStatusUpdated($order, 'pending', 'paid');

        $this->assertSame([PushChannel::class], $notification->via($user));
        $this->assertSame([], $notification->via(User::factory()->create(['role' => 'customer'])));
    }
}
