<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestCheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_add_to_cart_update_quantity_and_place_a_pickup_cash_order(): void
    {
        $item = $this->makeItem();
        $headers = [
            'X-MDelight-App' => 'android',
            'X-Guest-Cart' => 'guestcarttoken123456',
        ];

        $this->postJson('/api/v1/cart', ['item_id' => $item->id, 'quantity' => 1], $headers)
            ->assertOk()
            ->assertJsonPath('cart_count', 1);

        $cart = $this->getJson('/api/v1/cart', $headers)->assertOk();
        $lineId = $cart->json('items.0.id');

        $this->patchJson("/api/v1/cart/{$lineId}", ['quantity' => 2], $headers)
            ->assertOk()
            ->assertJsonPath('cart_count', 2);

        $this->getJson('/api/v1/checkout', $headers)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user', null)
            ->assertJsonPath('cart.total_quantity', 2);

        $placed = $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Guest Buyer',
            'customer_phone' => '08012345678',
            'customer_email' => 'guest@example.com',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
        ], $headers)->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['order_id', 'guest_token']);

        $orderId = $placed->json('order_id');
        $guestToken = $placed->json('guest_token');

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'user_id' => null,
            'customer_name' => 'Guest Buyer',
            'customer_phone' => '08012345678',
            'customer_email' => 'guest@example.com',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
        ]);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertNotEmpty($guestToken);
        $this->assertNotSame($guestToken, Order::find($orderId)?->guest_token);

        $this->getJson("/api/v1/guest/orders/{$orderId}", $headers + ['X-Guest-Order' => $guestToken])
            ->assertOk()
            ->assertJsonPath('order.id', $orderId)
            ->assertJsonPath('order.customer_name', 'Guest Buyer')
            ->assertJsonMissingPath('order.guest_token');

        $this->getJson("/api/v1/guest/orders/{$orderId}", $headers)
            ->assertForbidden();

        $this->getJson("/api/v1/orders/{$orderId}")
            ->assertUnauthorized();
    }

    public function test_guest_bank_transfer_can_upload_a_payment_receipt(): void
    {
        Storage::fake('local');
        $item = $this->makeItem();
        $headers = [
            'X-MDelight-App' => 'android',
            'X-Guest-Cart' => 'guestcartreceipt123456',
        ];

        $this->postJson('/api/v1/cart', ['item_id' => $item->id, 'quantity' => 1], $headers)->assertOk();

        $placed = $this->post('/api/v1/checkout', [
            'customer_name' => 'Guest Buyer',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'bank_transfer',
            'bank_receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ], $headers + ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('success', true);

        $order = Order::find($placed->json('order_id'));
        $this->assertNotNull($order);
        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertNotEmpty($order->bank_receipt_path);
        Storage::disk('local')->assertExists($order->bank_receipt_path);
    }

    public function test_guest_cart_requires_a_guest_cart_id(): void
    {
        $this->getJson('/api/v1/cart', ['X-MDelight-App' => 'android'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'A guest cart id is required.');
    }

    public function test_signed_in_customer_still_sees_full_order_history(): void
    {
        $user = $this->makeCustomer();
        $item = $this->makeItem();
        $user->cartItems()->create(['item_id' => $item->id, 'quantity' => 1]);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

        $placed = $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Customer',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
        ], $headers)->assertCreated();

        $this->assertNull($placed->json('guest_token'));
        $this->getJson('/api/v1/orders', $headers)
            ->assertOk()
            ->assertJsonPath('orders.0.id', $placed->json('order_id'));
    }

    public function test_login_merges_the_guest_cart_into_the_customer_cart(): void
    {
        $user = $this->makeCustomer();
        $item = $this->makeItem();
        $guestHeaders = ['X-Guest-Cart' => 'guestcarttoken123456'];

        $this->postJson('/api/v1/cart', ['item_id' => $item->id, 'quantity' => 2], $guestHeaders)->assertOk();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123',
        ], $guestHeaders)->assertOk();

        $this->getJson('/api/v1/cart', [
            'Authorization' => 'Bearer '.$login->json('token'),
        ])->assertOk()
            ->assertJsonPath('items.0.item_id', $item->id)
            ->assertJsonPath('items.0.quantity', 2);

        $this->assertSame(0, CartItem::forSession('app:guestcarttoken123456')->count());
    }

    public function test_unverified_signed_in_customer_still_cannot_checkout(): void
    {
        $user = User::create([
            'name' => 'Pending',
            'email' => 'pending-checkout@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $item = $this->makeItem();
        $user->cartItems()->create(['item_id' => $item->id, 'quantity' => 1]);

        $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Pending',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
        ], ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken])
            ->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
    }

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
            'quantity' => 10,
            'is_visible_online' => true,
        ]);
    }

    private function makeCustomer(): User
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'guest-merge@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $user->markEmailAsVerified();

        return $user;
    }
}
