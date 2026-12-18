<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPickAllTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'pick-all-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'superadmin',
            'is_active' => true,
            'permissions' => (new User(['role' => 'superadmin']))->getDefaultPermissions(),
        ]);
    }

    private function makeOrder(): Order
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'pick-customer-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'groceries'],
            ['name' => 'Groceries', 'is_active' => true]
        );

        $items = [];
        foreach (['1001', '1002', '1003'] as $posId) {
            $items[] = Item::create([
                'pos_item_id' => $posId,
                'name' => 'Item '.$posId.' '.uniqid(),
                'category_id' => $category->id,
                'cost_price' => 100,
                'selling_price' => 200,
                'quantity' => 50,
                'is_visible_online' => true,
            ]);
        }

        $order = Order::create([
            'user_id' => $customer->id,
            'customer_name' => 'Amina',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
            'status' => 'processing',
            'payment_status' => 'pending',
            'total_amount' => 600,
            'payment_reference' => 'ORD-'.uniqid(),
        ]);

        foreach ($items as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'item_id' => $item->id,
                'quantity' => 1,
                'price_at_order' => 200,
            ]);
        }

        return $order->fresh('items');
    }

    public function test_select_all_marks_every_item_as_picked(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder();

        $this->actingAs($admin)
            ->postJson(route('admin.orders.items.mark-all-picked', $order), ['picked' => true])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'picked' => true,
                'picked_count' => 3,
                'total_count' => 3,
            ]);

        $this->assertSame(3, $order->items()->whereNotNull('picked_at')->count());
        $this->assertTrue($order->items()->whereNotNull('picked_by')->exists());
    }

    public function test_clear_all_unmarks_every_item(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder();
        $order->items()->update(['picked_at' => now(), 'picked_by' => $admin->id]);

        $this->actingAs($admin)
            ->postJson(route('admin.orders.items.mark-all-picked', $order), ['picked' => false])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'picked' => false,
                'picked_count' => 0,
                'total_count' => 3,
            ]);

        $this->assertSame(0, $order->items()->whereNotNull('picked_at')->count());
    }
}
