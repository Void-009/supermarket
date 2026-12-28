<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemBarcode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_phone_catalog_includes_price_barcode_and_skips_hidden_items(): void
    {
        Item::forgetPackStockFlag();

        $category = Category::create([
            'name' => 'Rice',
            'slug' => 'rice',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        $item = Item::create([
            'pos_item_id' => '4401',
            'name' => 'Cache Rice',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 1000,
            'discount_percentage' => 10,
            'discount_is_active' => true,
            'quantity' => 6,
            'image_url' => 'items/cache-rice.jpg',
            'is_visible_online' => true,
        ]);

        ItemBarcode::create([
            'item_id' => $item->id,
            'barcode_type' => 'product_id',
            'barcode_value' => '1234567890123',
        ]);

        Item::create([
            'pos_item_id' => '4401@pack',
            'parent_item_number' => '4401',
            'name' => 'Cache Rice Pack',
            'category_id' => $category->id,
            'cost_price' => 80,
            'selling_price' => 800,
            'quantity' => 0,
            'is_visible_online' => true,
            'stock_status' => 'out_of_stock',
        ]);

        Item::create([
            'pos_item_id' => '4402',
            'name' => 'Secret Rice',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 50,
            'quantity' => 1,
            'is_visible_online' => false,
        ]);

        $stamp = $this->getJson(route('api.catalog.snapshot'))
            ->assertOk()
            ->assertJsonPath('count', 2);

        $this->assertNotEmpty($stamp->json('revision'));

        $page = $this->getJson(route('api.catalog.snapshot', ['page' => 1]))
            ->assertOk()
            ->json('items');

        $row = collect($page)->first(fn ($row) => $row[1] === 'Cache Rice');
        $this->assertNotNull($row);
        $this->assertSame(1000.0, (float) $row[5]);
        $this->assertSame(900.0, (float) $row[6]);
        $this->assertSame(6, (int) $row[7]);
        $this->assertSame('rice', $row[9]);
        $this->assertStringContainsString('1234567890123', $row[11]);
        $this->assertSame('items/cache-rice.jpg', $row[10]);

        $pack = collect($page)->first(fn ($row) => $row[1] === 'Cache Rice Pack');
        $this->assertNotNull($pack);
        $this->assertSame('items/cache-rice.jpg', $pack[10]);
        $this->assertSame(6, (int) $pack[7]);
        $this->assertSame('in_stock', $pack[12]);
        $this->assertFalse(collect($page)->contains(fn ($row) => $row[1] === 'Secret Rice'));
    }

    public function test_retrying_the_same_phone_add_does_not_double_the_cart(): void
    {
        $category = Category::create([
            'name' => 'Rice',
            'slug' => 'rice',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        $item = Item::create([
            'pos_item_id' => '4403',
            'name' => 'Cart Rice',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 200,
            'quantity' => 10,
            'is_visible_online' => true,
        ]);

        $this->postJson(route('cart.add'), [
            'item_id' => $item->id,
            'quantity' => 2,
            'client_add_id' => 'phone-1',
        ])->assertOk()->assertJsonPath('cart_count', 2);

        $this->postJson(route('cart.add'), [
            'item_id' => $item->id,
            'quantity' => 2,
            'client_add_id' => 'phone-1',
        ])->assertOk()
            ->assertJsonPath('duplicate', true)
            ->assertJsonPath('cart_count', 2);
    }
}
