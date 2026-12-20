<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function makeItem(): Item
    {
        $category = Category::create([
            'name' => 'Drinks',
            'is_active' => true,
        ]);

        return Item::create([
            'pos_item_id' => (string) mt_rand(100000, 999999),
            'name' => 'Cola 50cl',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 200,
            'quantity' => 20,
            'is_visible_online' => true,
        ]);
    }

    private function makeCustomer(array $overrides = []): User
    {
        $user = User::create(array_merge([
            'name' => 'Customer',
            'email' => 'customer-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ], $overrides));

        if (! array_key_exists('email_verified_at', $overrides)) {
            $user->markEmailAsVerified();
        }

        return $user;
    }

    public function test_unverified_customer_cannot_place_a_web_order(): void
    {
        $user = $this->makeCustomer(['email_verified_at' => null]);
        $item = $this->makeItem();
        $user->cartItems()->create(['item_id' => $item->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->post('/checkout/place-order', [
                'customer_name' => 'Customer',
                'customer_phone' => '08012345678',
                'delivery_method' => 'pickup',
                'payment_method' => 'cash_on_delivery',
            ])
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unverified_api_token_cannot_checkout_or_open_orders(): void
    {
        $user = $this->makeCustomer(['email_verified_at' => null]);
        $item = $this->makeItem();
        $user->cartItems()->create(['item_id' => $item->id, 'quantity' => 1]);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

        $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Customer',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
        ], $headers)->assertForbidden();

        $this->getJson('/api/v1/orders', $headers)->assertForbidden();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cart_rejects_quantities_over_the_cap(): void
    {
        $item = $this->makeItem();

        $this->postJson('/cart/add', [
            'item_id' => $item->id,
            'quantity' => 100,
        ])->assertStatus(422);
    }

    public function test_api_user_endpoint_does_not_leak_secrets(): void
    {
        $user = $this->makeCustomer();
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

        $response = $this->getJson('/api/user', $headers)->assertOk();

        $response->assertJsonMissingPath('password');
        $response->assertJsonMissingPath('remember_token');
        $response->assertJsonMissingPath('two_factor_secret');
        $response->assertJsonPath('email', $user->email);
    }

    public function test_forgot_password_does_not_reveal_whether_the_email_exists(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'missing@example.com',
        ])->assertOk()->assertJsonPath(
            'message',
            'If that email is registered, a password reset link has been sent.'
        );
    }

    public function test_deactivated_customer_token_is_rejected(): void
    {
        $user = $this->makeCustomer();
        $token = $user->createToken('test')->plainTextToken;
        $user->update(['is_active' => false]);

        $this->getJson('/api/v1/cart', [
            'Authorization' => 'Bearer '.$token,
        ])->assertForbidden();
    }

    public function test_staff_without_order_permission_cannot_use_the_admin_order_api(): void
    {
        $staff = User::create([
            'name' => 'Agent',
            'email' => 'agent-no-orders@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'agent',
            'is_active' => true,
            'permissions' => ['process_orders' => false, 'manage_chat' => true],
        ]);
        $staff->markEmailAsVerified();

        $this->getJson('/api/v1/admin/orders', [
            'Authorization' => 'Bearer '.$staff->createToken('test')->plainTextToken,
        ])->assertForbidden();
    }

    public function test_staff_without_revenue_permission_does_not_receive_dashboard_revenue(): void
    {
        $staff = User::create([
            'name' => 'Agent',
            'email' => 'agent-no-revenue@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'agent',
            'is_active' => true,
            'permissions' => ['process_orders' => true, 'view_revenue' => false],
        ]);
        $staff->markEmailAsVerified();

        $this->actingAs($staff)
            ->getJson(route('admin.dashboard.live'))
            ->assertOk()
            ->assertJsonMissingPath('total_revenue');

        $this->getJson('/api/v1/admin/dashboard', [
            'Authorization' => 'Bearer '.$staff->createToken('test')->plainTextToken,
        ])->assertOk()->assertJsonMissingPath('stats.total_revenue');
    }

    public function test_staff_without_settings_permission_cannot_read_admin_settings(): void
    {
        $staff = User::create([
            'name' => 'Agent',
            'email' => 'agent-no-settings@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'agent',
            'is_active' => true,
            'permissions' => ['process_orders' => true],
        ]);
        $staff->markEmailAsVerified();

        $this->getJson('/api/v1/admin/settings', [
            'Authorization' => 'Bearer '.$staff->createToken('test')->plainTextToken,
        ])->assertForbidden();
    }

    public function test_agent_cannot_verify_payment_on_another_agents_order(): void
    {
        $agent = User::create([
            'name' => 'Agent',
            'email' => 'agent-pay@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'agent',
            'is_active' => true,
            'permissions' => ['process_orders' => true],
        ]);
        $agent->markEmailAsVerified();

        $other = User::create([
            'name' => 'Other Agent',
            'email' => 'other-agent@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'agent',
            'is_active' => true,
            'permissions' => ['process_orders' => true],
        ]);

        $order = Order::create([
            'user_id' => $this->makeCustomer()->id,
            'customer_name' => 'Customer',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'bank_transfer',
            'status' => 'processing',
            'total_amount' => 400,
            'payment_status' => 'pending',
            'payment_reference' => 'ORD-IDOR',
            'delivery_fee' => 0,
            'delivery_fee_status' => 'standard',
            'processed_by' => $other->id,
        ]);

        $this->actingAs($agent)
            ->put(route('admin.orders.verify-payment', $order), [
                'payment_status' => 'verified',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'pending',
        ]);
    }
}
