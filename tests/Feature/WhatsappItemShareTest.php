<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsappItemShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_and_admin_can_share_a_selected_item_with_price_and_description(): void
    {
        $category = Category::create([
            'name' => 'Rice',
            'slug' => 'rice',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        $item = Item::create([
            'pos_item_id' => '88001',
            'name' => 'Share Rice',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 1250,
            'quantity' => 4,
            'description' => '<p>Long grain for the week.</p>',
            'image_url' => 'items/rice.jpg',
            'is_visible_online' => true,
        ]);

        $payload = $item->fresh()->whatsappSharePayload();
        $this->assertSame('Share Rice', $payload['name']);
        $this->assertSame('₦1,250.00', $payload['price']);
        $this->assertSame('Long grain for the week.', $payload['description']);
        $this->assertStringContainsString('/shop/'.$item->slug, $payload['url']);

        $shop = $this->get(route('shop.index', ['category' => 'rice']))->assertOk();
        $shop->assertDontSee('item-share-toggle', false);
        $shop->assertDontSee('WhatsApp chat', false);
        $shop->assertDontSee('WhatsApp status', false);
        $shop->assertSee('₦1,250.00', false);

        $plain = Item::create([
            'pos_item_id' => '88002',
            'name' => 'Plain Rice',
            'category_id' => $category->id,
            'cost_price' => 50,
            'selling_price' => 400,
            'quantity' => 2,
            'description' => '   ',
            'is_visible_online' => true,
        ]);
        $this->assertSame('', $plain->fresh()->whatsappSharePayload()['description']);

        $admin = User::create([
            'name' => 'Staff',
            'email' => 'share-items@test.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
            'permissions' => ['modify_items' => true, 'share_whatsapp' => true],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.items.index', ['search' => 'Share Rice']))
            ->assertOk()
            ->assertSee('WhatsApp chat', false)
            ->assertSee('captionShareImage', false)
            ->assertSee('Long grain for the week.', false)
            ->assertSee('₦1,250.00', false);
    }

    public function test_only_staff_with_the_share_permission_see_the_buttons(): void
    {
        $category = Category::create([
            'name' => 'Rice',
            'slug' => 'rice',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        Item::create([
            'pos_item_id' => '88011',
            'name' => 'Share Rice',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 1250,
            'quantity' => 4,
            'is_visible_online' => true,
        ]);

        $this->get(route('shop.index', ['category' => 'rice']))
            ->assertOk()
            ->assertDontSee('item-share-toggle', false)
            ->assertDontSee('>WhatsApp chat<', false);

        $customer = $this->user('customer', [], 'share-customer@test.com');
        $this->actingAs($customer)
            ->get(route('shop.index', ['category' => 'rice']))
            ->assertOk()
            ->assertDontSee('item-share-toggle', false);

        $agent = $this->user('agent', ['share_whatsapp' => false]);
        $this->actingAs($agent)
            ->get(route('shop.index', ['category' => 'rice']))
            ->assertOk()
            ->assertDontSee('item-share-toggle', false);

        $agent->update(['permissions' => ['share_whatsapp' => true]]);
        $this->actingAs($agent->fresh())
            ->get(route('shop.index', ['category' => 'rice']))
            ->assertOk()
            ->assertSee('item-share-toggle', false)
            ->assertSee('WhatsApp chat', false);

        $admin = $this->user('admin', ['modify_items' => true, 'share_whatsapp' => false], 'share-admin@test.com');
        $this->actingAs($admin)
            ->get(route('admin.items.index'))
            ->assertOk()
            ->assertDontSee('shareCheckedAdminItems', false);

        $superadmin = $this->user('superadmin', ['share_whatsapp' => false], 'share-super@test.com');
        $this->actingAs($superadmin)
            ->get(route('shop.index', ['category' => 'rice']))
            ->assertOk()
            ->assertSee('item-share-toggle', false);
    }

    private function user(string $role, array $permissions, string $email = 'share-person@test.com'): User
    {
        return User::create([
            'name' => 'Staff',
            'email' => $email,
            'password' => 'Password123',
            'role' => $role,
            'is_active' => true,
            'permissions' => $permissions,
        ]);
    }
}
