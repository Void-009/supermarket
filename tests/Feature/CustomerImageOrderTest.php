<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerImageOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_items_without_a_photo_sink_on_the_shop_and_stay_put_in_admin(): void
    {
        $category = Category::create([
            'name' => 'Rice',
            'slug' => 'rice',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        $picturedOld = $this->item($category, 'Pictured Old Rice', 'items/old.jpg', now()->subDays(3));
        $noPhoto = $this->item($category, 'Brand New Rice', null, now());
        $picturedNew = $this->item($category, 'Pictured New Rice', 'items/new.jpg', now()->addMinute());

        $shop = $this->get(route('shop.index', ['category' => 'rice']))
            ->assertOk()
            ->viewData('items');

        $this->assertSame(
            [$picturedNew->name, $picturedOld->name, $noPhoto->name],
            $shop->pluck('name')->all()
        );

        $byPrice = $this->get(route('shop.index', ['category' => 'rice', 'sort' => 'price_asc']))
            ->assertOk()
            ->viewData('items');

        $this->assertSame($noPhoto->name, $byPrice->last()->name);
        $this->assertNotSame($noPhoto->name, $byPrice->first()->name);

        $admin = User::create([
            'name' => 'Staff',
            'email' => 'items-order@test.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
            'permissions' => ['modify_items' => true],
        ]);

        $adminList = $this->actingAs($admin)
            ->get(route('admin.items.index', ['category_id' => $category->id]))
            ->assertOk()
            ->viewData('items');

        $this->assertSame(
            [$picturedNew->name, $noPhoto->name, $picturedOld->name],
            $adminList->pluck('name')->all()
        );
    }

    private function item(Category $category, string $name, ?string $image, $createdAt): Item
    {
        $item = Item::create([
            'pos_item_id' => (string) random_int(1000, 999999),
            'name' => $name,
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => $image ? 500 : 100,
            'quantity' => 4,
            'image_url' => $image,
            'is_visible_online' => true,
        ]);

        $item->forceFill(['created_at' => $createdAt])->save();

        return $item;
    }
}
