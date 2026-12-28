<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogSearchAndStockTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Item::forgetPackStockFlag();
        Item::setPackStockEnabled(true);

        $this->category = Category::create([
            'name' => 'Cake Items',
            'slug' => 'cake-items',
            'is_active' => true,
            'show_on_home' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Item::forgetPackStockFlag();

        parent::tearDown();
    }

    public function test_shop_search_finds_a_double_spaced_parent_and_a_child_only_name(): void
    {
        [$parent] = $this->makeSafFamily();

        $this->get('/shop?search='.urlencode('SAF Instant'))
            ->assertOk()
            ->assertSee($parent->name, false);

        $this->get('/shop?search=YiesT')
            ->assertOk()
            ->assertSee($parent->name, false);
    }

    public function test_api_search_returns_the_parent_with_purchasable_pack_stock(): void
    {
        [$parent, $roll, $carton] = $this->makeSafFamily();

        $response = $this->getJson('/api/v1/search?q='.urlencode('SAF Instant'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.id', $parent->id)
            ->assertJsonPath('items.0.stock', 6602)
            ->assertJsonPath('items.0.stock_status', 'in_stock');

        $variations = collect($response->json('items.0.variations'));
        $this->assertSame(550, (int) $variations->firstWhere('id', $roll->id)['stock']);
        $this->assertSame(36, (int) $variations->firstWhere('id', $carton->id)['stock']);

        $this->getJson('/api/v1/search?q=YiesT')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.id', $parent->id);
    }

    public function test_catalog_snapshot_reports_pack_stock_status_from_parent_units(): void
    {
        [, $roll] = $this->makeSafFamily();

        $page = $this->getJson(route('api.catalog.snapshot', ['page' => 1]))
            ->assertOk()
            ->json('items');

        $row = collect($page)->first(fn ($item) => (int) $item[0] === $roll->id);
        $this->assertNotNull($row);
        $this->assertSame(550, (int) $row[7]);
        $this->assertSame('in_stock', $row[12]);
    }

    public function test_pos_sync_collapses_repeated_spaces_in_item_names(): void
    {
        $user = User::factory()->create(['role' => 'agent']);
        Sanctum::actingAs($user, ['pos:sync']);

        $this->postJson('/api/pos/sync', [
            'sync_id' => fake()->uuid(),
            'source' => 'pos-agent',
            'items' => [[
                'action' => 'create',
                'pos_item_id' => '4701',
                'name' => 'SAF  Instant Yeast Sachet 11g 12*15',
                'category' => 'Cake Items',
                'selling_price' => 180,
                'cost_price' => 144.44,
                'quantity' => 20,
            ]],
        ])->assertStatus(202);

        $this->assertSame(
            'SAF Instant Yeast Sachet 11g 12*15',
            Item::where('pos_item_id', '4701')->value('name')
        );
    }

    /**
     * @return array{0: Item, 1: Item, 2: Item}
     */
    private function makeSafFamily(): array
    {
        $parent = Item::create([
            'pos_item_id' => '4701',
            'name' => 'SAF  Instant Yeast Sachet 11g 12*15',
            'category_id' => $this->category->id,
            'cost_price' => 144.44,
            'selling_price' => 180,
            'quantity' => 6602,
            'unit_quantity' => 1,
            'is_visible_online' => true,
            'stock_status' => 'in_stock',
        ]);

        $roll = Item::create([
            'pos_item_id' => '4701@1768',
            'parent_item_number' => '4701',
            'name' => 'SAF Instant YiesT Sachet 11g 12*15(Roll)',
            'category_id' => $this->category->id,
            'cost_price' => 1733.33,
            'selling_price' => 1900,
            'quantity' => 5,
            'unit_quantity' => 12,
            'is_visible_online' => true,
            'stock_status' => 'out_of_stock',
        ]);

        $carton = Item::create([
            'pos_item_id' => '4701@4524',
            'parent_item_number' => '4701',
            'name' => 'SAF Instant YiesT Sachet 11g 12*15  ( Carton )',
            'category_id' => $this->category->id,
            'cost_price' => 26000,
            'selling_price' => 29000,
            'quantity' => 5,
            'unit_quantity' => 180,
            'is_visible_online' => true,
            'stock_status' => 'out_of_stock',
        ]);

        return [$parent, $roll, $carton];
    }
}
