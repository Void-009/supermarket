<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemBarcode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScanMatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_number_matches_an_item_id_or_a_barcode_and_a_till_code_keeps_the_quantity(): void
    {
        $category = Category::create([
            'name' => 'Grocery',
            'slug' => 'grocery',
            'is_active' => true,
        ]);

        $sugar = Item::create([
            'pos_item_id' => '1070',
            'name' => 'Sugar Awo',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 500,
            'quantity' => 8,
            'is_visible_online' => true,
        ]);

        Item::create([
            'pos_item_id' => '1070@4',
            'parent_item_number' => '1070',
            'name' => 'Sugar Awo Pack',
            'category_id' => $category->id,
            'cost_price' => 400,
            'selling_price' => 1800,
            'quantity' => 3,
            'is_visible_online' => true,
        ]);

        $rice = Item::create([
            'pos_item_id' => '2200',
            'name' => 'Rice Bag',
            'category_id' => $category->id,
            'cost_price' => 1000,
            'selling_price' => 2500,
            'quantity' => 5,
            'is_visible_online' => true,
        ]);

        ItemBarcode::create([
            'item_id' => $rice->id,
            'barcode_type' => 'product_id',
            'barcode_value' => '6151040200012',
        ]);

        $this->getJson('/api/search?q=1070&by=code')
            ->assertOk()
            ->assertJsonPath('exact_match', true)
            ->assertJsonPath('mode', 'id')
            ->assertJsonPath('quantity', 1)
            ->assertJsonPath('items.0.id', $sugar->id);

        $this->getJson('/api/search?q=1070*2&by=code')
            ->assertOk()
            ->assertJsonPath('exact_match', true)
            ->assertJsonPath('items.0.id', $sugar->id)
            ->assertJsonPath('quantity', 2);

        $this->getJson('/api/price-checker/search?q='.urlencode('1070@4').'&by=code')
            ->assertOk()
            ->assertJsonPath('exact_match', true)
            ->assertJsonPath('mode', 'id')
            ->assertJsonPath('items.0.name', 'Sugar Awo Pack');

        $this->getJson('/api/search?q=6151040200012&by=code')
            ->assertOk()
            ->assertJsonPath('exact_match', true)
            ->assertJsonPath('mode', 'barcode')
            ->assertJsonPath('items.0.id', $rice->id);

        $this->getJson('/api/search?q=0000000000000&by=code')
            ->assertOk()
            ->assertJsonPath('exact_match', false)
            ->assertJsonPath('items', []);
    }
}
