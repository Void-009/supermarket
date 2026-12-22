<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosBarcodeSheetTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'pos-barcodes-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);
    }

    private function makeOrder(string $status, bool $picked): Order
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'pos-customer-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $category = Category::firstOrCreate(
            ['slug' => 'groceries'],
            ['name' => 'Groceries', 'is_active' => true]
        );

        $sugar = Item::create([
            'pos_item_id' => '1070',
            'name' => 'Sugar Awo '.uniqid(),
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 200,
            'quantity' => 50,
            'is_visible_online' => true,
        ]);

        $variation = Item::create([
            'pos_item_id' => '1070@4',
            'parent_item_number' => '1070',
            'name' => 'Sugar Awo Variation '.uniqid(),
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 800,
            'quantity' => 20,
            'is_visible_online' => true,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'customer_name' => 'Amina',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
            'status' => $status,
            'payment_status' => 'pending',
            'total_amount' => 2000,
            'payment_reference' => 'ORD-'.uniqid(),
        ]);

        foreach ([[$sugar, 2], [$variation, 3]] as [$item, $qty]) {
            OrderItem::create([
                'order_id' => $order->id,
                'item_id' => $item->id,
                'quantity' => $qty,
                'price_at_order' => $item->selling_price,
                'picked_at' => $picked ? now() : null,
            ]);
        }

        return $order;
    }

    private function buttonClasses(string $html): array
    {
        preg_match_all('/class="([^"]*js-pos-barcode-btn[^"]*)"/', $html, $matches);

        return $matches[1];
    }

    public function test_button_stays_hidden_until_every_item_is_picked(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder('processing', false);

        $html = $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->getContent();

        $classes = $this->buttonClasses($html);
        $this->assertCount(2, $classes);
        foreach ($classes as $class) {
            $this->assertStringContainsString('hidden', $class);
        }
    }

    public function test_button_appears_when_picking_is_finished(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder('processing', true);

        $html = $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->getContent();

        $classes = $this->buttonClasses($html);
        $this->assertCount(2, $classes);
        foreach ($classes as $class) {
            $this->assertStringNotContainsString('hidden', $class);
        }
    }

    public function test_button_stays_available_after_the_order_is_paid(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder('paid', false);

        $html = $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->getContent();

        foreach ($this->buttonClasses($html) as $class) {
            $this->assertStringNotContainsString('hidden', $class);
        }
    }

    public function test_sheet_prints_the_whole_order_as_one_barcode(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder('processing', true);

        $order->load('items.item');

        $html = $this->actingAs($admin)
            ->get(route('admin.orders.pos-barcodes', $order))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('BSALE:1070,200,2;1070@4,800,3', $html);
        $this->assertStringContainsString('size: 80mm auto', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringNotContainsString('<svg xmlns="http://www.w3.org/2000/svg"', $html);
        foreach ($order->items as $line) {
            $this->assertStringNotContainsString($line->item->name, $html);
        }
    }

    public function test_cancelled_order_has_no_barcode_button(): void
    {
        $admin = $this->makeAdmin();
        $order = $this->makeOrder('cancelled', true);

        $html = $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->getContent();

        $this->assertSame([], $this->buttonClasses($html));
    }
}
