<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HeroCollection;
use App\Models\HeroCollectionItem;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroCollectionTest extends TestCase
{
    use RefreshDatabase;

    private function item(string $name): Item
    {
        $category = Category::firstOrCreate(
            ['slug' => 'groceries'],
            ['name' => 'Groceries', 'is_active' => true]
        );

        return Item::create([
            'pos_item_id' => (string) random_int(1000, 999999),
            'name' => $name,
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 250,
            'quantity' => 10,
            'is_visible_online' => true,
        ]);
    }

    private function collection(string $title, array $extra = []): HeroCollection
    {
        return HeroCollection::create(array_merge([
            'title' => $title,
            'duration_seconds' => 30,
            'sort_order' => 1,
            'is_active' => true,
            'background_mode' => 'theme',
            'theme' => 'emerald',
        ], $extra));
    }

    public function test_homepage_hero_stays_as_it_is_until_a_collection_is_on(): void
    {
        $item = $this->item('Sugar Awo '.uniqid());
        $collection = $this->collection('Hidden picks', ['is_active' => false]);
        HeroCollectionItem::create([
            'hero_collection_id' => $collection->id,
            'item_id' => $item->id,
            'sort_order' => 1,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(__('messages.hero_title_1'))
            ->assertDontSee('Open collection');
    }

    public function test_homepage_plays_each_collection_for_its_duration(): void
    {
        $firstItem = $this->item('Sugar Awo '.uniqid());
        $secondItem = $this->item('Flour Awo '.uniqid());
        $first = $this->collection('Week picks', ['duration_seconds' => 15, 'theme' => 'neon', 'sort_order' => 1]);
        $second = $this->collection('Night market', ['duration_seconds' => 40, 'theme' => 'stars', 'sort_order' => 2]);
        HeroCollectionItem::create(['hero_collection_id' => $first->id, 'item_id' => $firstItem->id, 'sort_order' => 1]);
        HeroCollectionItem::create(['hero_collection_id' => $second->id, 'item_id' => $secondItem->id, 'sort_order' => 1]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('Week picks', $html);
        $this->assertStringContainsString('Night market', $html);
        $this->assertStringContainsString($firstItem->name, $html);
        $this->assertStringContainsString('\u0022theme\u0022:\u0022neon\u0022', $html);
        $this->assertStringContainsString('\u0022theme\u0022:\u0022stars\u0022', $html);
        $this->assertStringContainsString('\u0022duration_seconds\u0022:15', $html);
        $this->assertStringContainsString('\u0022duration_seconds\u0022:40', $html);
        $this->assertStringNotContainsString(__('messages.hero_title_1'), $html);
    }

    public function test_customer_can_open_the_collection(): void
    {
        $item = $this->item('Flour Awo '.uniqid());
        $collection = $this->collection('Week picks');
        HeroCollectionItem::create(['hero_collection_id' => $collection->id, 'item_id' => $item->id, 'sort_order' => 1]);

        $this->get(route('collection.show', $collection))
            ->assertOk()
            ->assertSee('Week picks')
            ->assertSee($item->name)
            ->assertSee(route('shop.show', $item->slug), false);
    }

    public function test_adding_from_search_stays_on_the_page(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'hero-add-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);
        $collection = $this->collection('Week picks');
        $item = $this->item('Sugar Awo '.uniqid());

        $this->actingAs($admin)
            ->postJson(route('admin.hero-collection.items.store', $collection), ['item_id' => $item->id])
            ->assertOk()
            ->assertJsonPath('row.name', $item->name);

        $this->assertDatabaseHas('hero_collection_items', [
            'hero_collection_id' => $collection->id,
            'item_id' => $item->id,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.hero-collection.items.store', $collection), ['item_id' => $item->id])
            ->assertStatus(422)
            ->assertJsonPath('message', 'That item is already in this collection.');

        $row = HeroCollectionItem::where('item_id', $item->id)->first();
        $this->actingAs($admin)
            ->deleteJson(route('admin.hero-collection.items.destroy', [$collection, $row]))
            ->assertOk();
        $this->assertDatabaseMissing('hero_collection_items', ['id' => $row->id]);
    }

    public function test_admin_can_open_the_hero_collection_page(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'hero-'.uniqid().'@test.com',
            'password' => bcrypt('Password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.hero-collection.index'))
            ->assertOk()
            ->assertSee('Homepage hero collections')
            ->assertSee('Your collections');
    }
}
