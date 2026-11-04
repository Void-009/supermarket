<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Item;
use App\Models\Setting;
use App\Models\User;
use App\Services\PosSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VariationPackStockTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        // The flag is memoised per request; a fresh test needs a fresh read.
        Item::forgetPackStockFlag();

        $this->category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Item::forgetPackStockFlag();

        parent::tearDown();
    }

    private function makeItem(array $attributes = []): Item
    {
        return Item::create(array_merge([
            'pos_item_id' => (string) fake()->unique()->numberBetween(10000, 99999),
            'parent_item_number' => null,
            'category_id' => $this->category->id,
            'name' => 'Test item',
            'slug' => 'test-item-'.fake()->unique()->numberBetween(1, 999999),
            'cost_price' => 100,
            'selling_price' => 120,
            'quantity' => 0,
            'unit_quantity' => 1,
            'is_visible_online' => true,
            'pos_inactive' => false,
            'stock_status' => 'in_stock',
        ], $attributes));
    }

    /**
     * @return array{0: Item, 1: Item}
     */
    private function makeFamily(int $packSize, int $parentQuantity, array $childAttributes = []): array
    {
        $parentId = (string) fake()->unique()->numberBetween(1000, 9999);

        $parent = $this->makeItem([
            'pos_item_id' => $parentId,
            'name' => '20 Leaves 2D 18*12',
            'quantity' => $parentQuantity,
            'cost_price' => 100,
            'selling_price' => 120,
        ]);

        $child = $this->makeItem(array_merge([
            'pos_item_id' => $parentId.'@1',
            'parent_item_number' => $parentId,
            'name' => '20 Leaves 2D 18*12 (sunki)',
            'quantity' => 0,
            'cost_price' => 100 * $packSize,
            'selling_price' => 120 * $packSize,
            'unit_quantity' => $packSize,
        ], $childAttributes));

        return [$parent->fresh(), $child->fresh()];
    }

    public function test_pack_rule_is_off_by_default(): void
    {
        [$parent, $child] = $this->makeFamily(18, 17);

        $this->assertFalse(Item::packStockEnabled());
        $this->assertSame(17, $child->effectiveQuantity());
        $this->assertNull($child->maxPurchasableQuantity());
        $this->assertTrue($child->isPurchasableOnline());
    }

    public function test_pack_rule_makes_a_carton_unavailable_when_the_parent_cannot_make_one(): void
    {
        [, $child] = $this->makeFamily(18, 17);

        Item::setPackStockEnabled(true);

        $this->assertSame(0, $child->effectiveQuantity());
        $this->assertSame(0, $child->maxPurchasableQuantity());
        $this->assertFalse($child->isPurchasableOnline());
    }

    public function test_pack_rule_counts_complete_packs_only(): void
    {
        [, $child] = $this->makeFamily(18, 36);

        Item::setPackStockEnabled(true);

        $this->assertSame(2, $child->effectiveQuantity());
        $this->assertSame(2, $child->maxPurchasableQuantity());
        $this->assertTrue($child->isPurchasableOnline());
    }

    public function test_single_piece_variation_follows_the_parent_quantity(): void
    {
        [, $child] = $this->makeFamily(1, 17);

        Item::setPackStockEnabled(true);

        $this->assertSame(17, $child->effectiveQuantity());
    }

    public function test_a_smaller_unit_is_not_divided_by_the_pack_size(): void
    {
        [, $child] = $this->makeFamily(50, 1, [
            'name' => '2Miter Leda (Half Boundle)',
            'cost_price' => 50,
            'selling_price' => 60,
        ]);

        Item::setPackStockEnabled(true);

        $this->assertTrue($child->isSmallerUnitThanParent());
        $this->assertSame(1, $child->effectiveQuantity());
        $this->assertTrue($child->isPurchasableOnline());
    }

    public function test_admin_override_wins_over_the_pos_pack_size(): void
    {
        [, $child] = $this->makeFamily(18, 12, [
            'unit_quantity_override' => 6,
        ]);

        Item::setPackStockEnabled(true);

        $this->assertSame(6, $child->packSize());
        $this->assertSame(2, $child->effectiveQuantity());
    }

    public function test_cart_rejects_more_than_the_available_packs(): void
    {
        [, $child] = $this->makeFamily(18, 18);

        Item::setPackStockEnabled(true);

        $this->postJson('/cart/add', [
            'item_id' => $child->id,
            'quantity' => 2,
        ])->assertStatus(422);

        $this->postJson('/cart/add', [
            'item_id' => $child->id,
            'quantity' => 1,
        ])->assertOk();

        $this->postJson('/cart/add', [
            'item_id' => $child->id,
            'quantity' => 1,
        ])->assertStatus(422);
    }

    public function test_checkout_blocks_a_cart_that_is_no_longer_available(): void
    {
        [, $child] = $this->makeFamily(18, 17);

        Item::setPackStockEnabled(true);

        CartItem::create([
            'user_id' => null,
            'session_id' => 'pack-stock-test-session',
            'item_id' => $child->id,
            'quantity' => 1,
        ]);

        $response = $this->withSession(['cart_session_id' => 'pack-stock-test-session'])
            ->post('/checkout/place-order', [
                'customer_name' => 'Test Customer',
                'customer_phone' => '08000000000',
                'delivery_method' => 'pickup',
                'payment_method' => 'cash_on_delivery',
            ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error');
    }

    public function test_pos_sync_stores_the_unit_quantity(): void
    {
        $service = new PosSyncService;

        $service->process([
            'action' => 'create',
            'pos_item_id' => '7000',
            'name' => 'Cway Juice',
            'category' => 'Drinks',
            'cost_price' => 100,
            'selling_price' => 120,
            'quantity' => 24,
        ]);

        $service->process([
            'action' => 'create',
            'pos_item_id' => '7000@1',
            'name' => 'Cway Juice (Carton)',
            'category' => 'Drinks',
            'cost_price' => 1200,
            'selling_price' => 1440,
            'quantity' => 0,
            'unit_quantity' => 12,
        ]);

        $carton = Item::where('pos_item_id', '7000@1')->firstOrFail();

        $this->assertSame(12, $carton->unit_quantity);
        $this->assertSame(12, $carton->packSize());
    }

    public function test_sync_update_keeps_the_admin_override(): void
    {
        $service = new PosSyncService;

        $service->process([
            'action' => 'create',
            'pos_item_id' => '7100',
            'name' => 'Viva Tissue',
            'category' => 'Household',
            'cost_price' => 100,
            'selling_price' => 120,
            'quantity' => 10,
        ]);

        $service->process([
            'action' => 'create',
            'pos_item_id' => '7100@1',
            'name' => 'Viva Tissue (Carton)',
            'category' => 'Household',
            'cost_price' => 800,
            'selling_price' => 960,
            'quantity' => 0,
            'unit_quantity' => 8,
        ]);

        $carton = Item::where('pos_item_id', '7100@1')->firstOrFail();
        $carton->update(['unit_quantity_override' => 4]);

        $service->process([
            'action' => 'update',
            'pos_item_id' => '7100@1',
            'unit_quantity' => 10,
        ]);

        $carton->refresh();

        $this->assertSame(10, $carton->unit_quantity);
        $this->assertSame(4, $carton->unit_quantity_override);
        $this->assertSame(4, $carton->packSize());
    }

    public function test_blank_pos_pack_size_is_stored_as_one(): void
    {
        $service = new PosSyncService;

        $service->process([
            'action' => 'create',
            'pos_item_id' => '7200',
            'name' => 'Loose Item',
            'category' => 'Test',
            'cost_price' => 100,
            'selling_price' => 120,
            'quantity' => 5,
            'unit_quantity' => 0,
        ]);

        $item = Item::where('pos_item_id', '7200')->firstOrFail();

        $this->assertSame(1, $item->unit_quantity);
        $this->assertSame(1, $item->packSize());
    }

    private function makeSuperadmin(): User
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'pack-stock-admin@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);
        $admin->markEmailAsVerified();

        return $admin;
    }

    public function test_pack_stock_preview_page_and_data_load(): void
    {
        $admin = $this->makeSuperadmin();
        $this->makeFamily(18, 17);

        $this->actingAs($admin)
            ->get('/admin/items/variations/pack-stock')
            ->assertOk()
            ->assertSee('Pack Stock Preview');

        $this->actingAs($admin)
            ->getJson('/admin/items/variations/pack-stock/data')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('stats.total', 1)
            ->assertJsonPath('stats.newly_out', 1)
            ->assertJsonPath('stats.pack_tracked', 1)
            ->assertJsonPath('items.0.available', 0)
            ->assertJsonPath('items.0.pack_size', 18);
    }

    public function test_pack_stock_override_and_toggle_endpoints(): void
    {
        $admin = $this->makeSuperadmin();
        [, $child] = $this->makeFamily(18, 12);

        $this->actingAs($admin)
            ->postJson('/admin/items/variations/pack-stock/override', [
                'id' => $child->id,
                'unit_quantity_override' => 6,
            ])
            ->assertOk()
            ->assertJsonPath('pack_size', 6)
            ->assertJsonPath('available', 2);

        $this->assertSame(6, $child->fresh()->unit_quantity_override);

        $this->actingAs($admin)
            ->postJson('/admin/items/variations/pack-stock/toggle', ['enabled' => true])
            ->assertOk()
            ->assertJsonPath('enabled', true);

        $this->assertSame('1', Setting::get('variation_pack_stock_enabled'));
        $this->assertTrue(Item::packStockEnabled());
        $this->assertSame(2, $child->fresh()->effectiveQuantity());
    }

    public function test_clearing_the_override_falls_back_to_the_pos_pack_size(): void
    {
        $admin = $this->makeSuperadmin();
        [, $child] = $this->makeFamily(18, 12, ['unit_quantity_override' => 5]);

        $this->actingAs($admin)
            ->postJson('/admin/items/variations/pack-stock/override', [
                'id' => $child->id,
                'unit_quantity_override' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('pack_size', 18);

        $this->assertNull($child->fresh()->unit_quantity_override);
    }
}
