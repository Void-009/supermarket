<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardResponsiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_recent_orders_keep_phone_details_behind_a_toggle(): void
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Amina Bello',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
            'status' => 'new',
            'total_amount' => 2500,
            'payment_status' => 'pending',
            'payment_reference' => 'ORD-PHONE1',
            'delivery_fee' => 0,
            'delivery_fee_status' => 'standard',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Show details', false);
        $response->assertSee('recent-order-details-'.$order->id, false);
        $response->assertSee('Amina Bello', false);
        $response->assertDontSee('min-w-[600px]', false);

        $live = $this->actingAs($admin)->getJson(route('admin.dashboard.live'));
        $live->assertOk();
        $html = $live->json('recent_html');
        $this->assertStringContainsString('Show details', $html);
        $this->assertStringContainsString('md:hidden', $html);
        $this->assertStringContainsString('hidden md:block', $html);
        $this->assertStringNotContainsString('min-w-[600px]', $html);
    }

    public function test_admin_list_pages_offer_phone_details(): void
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        Order::create([
            'user_id' => $admin->id,
            'customer_name' => 'Amina Bello',
            'customer_phone' => '08012345678',
            'delivery_method' => 'pickup',
            'payment_method' => 'cash_on_delivery',
            'status' => 'new',
            'total_amount' => 2500,
            'payment_status' => 'pending',
            'payment_reference' => 'ORD-PHONE2',
            'delivery_fee' => 0,
            'delivery_fee_status' => 'standard',
        ]);

        $pages = [
            'admin.orders.index',
            'admin.items.index',
            'admin.categories.index',
            'admin.users.index',
            'admin.delivery-locations.index',
            'admin.complaints.index',
            'admin.discount-campaigns.index',
            'admin.bank-accounts.index',
            'admin.revenue.index',
            'admin.items.missing-images',
            'admin.pos-sync.index',
            'admin.sync.index',
        ];

        foreach ($pages as $name) {
            $response = $this->actingAs($admin)->get(route($name));
            $response->assertOk();
            $html = $response->getContent();
            $this->assertStringNotContainsString('min-w-[900px]', $html, $name);
            $this->assertStringNotContainsString('min-w-[800px]', $html, $name);
        }

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertSee('Show details', false)
            ->assertSee('Amina Bello', false);
    }
}
