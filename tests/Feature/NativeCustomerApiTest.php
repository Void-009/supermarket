<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HeroCollection;
use App\Models\HeroCollectionItem;
use App\Models\Item;
use App\Models\SlideshowImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NativeCustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_register_skips_turnstile_and_creates_a_website_user(): void
    {
        Notification::fake();
        config([
            'registration.turnstile.site_key' => 'site-key',
            'registration.turnstile.secret_key' => 'secret-key',
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'App User',
            'email' => 'app-user@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'phone' => '08012345678',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token']);

        $user = User::where('email', 'app-user@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, \App\Notifications\VerifyEmail::class);
    }

    public function test_website_register_still_requires_the_security_check_when_turnstile_is_on(): void
    {
        config([
            'registration.turnstile.site_key' => 'site-key',
            'registration.turnstile.secret_key' => 'secret-key',
        ]);
        Http::fake();

        $this->from('/register')->post('/register', [
            'name' => 'Web User',
            'email' => 'web-user@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ])->assertSessionHasErrors('challenge');

        $this->assertDatabaseMissing('users', ['email' => 'web-user@example.com']);
        Http::assertNothingSent();
    }

    public function test_website_login_requires_turnstile_when_keys_are_set(): void
    {
        config([
            'registration.turnstile.site_key' => 'site-key',
            'registration.turnstile.secret_key' => 'secret-key',
        ]);
        Http::fake();

        $user = User::create([
            'name' => 'Website Customer',
            'email' => 'web-login@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $user->markEmailAsVerified();

        $this->get('/login')
            ->assertOk()
            ->assertSee('cf-turnstile', false)
            ->assertSee('site-key', false);

        $this->post('/login', [
            'email' => 'web-login@example.com',
            'password' => 'Password123',
        ])->assertSessionHasErrors('challenge');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_website_login_accepts_a_valid_turnstile_token(): void
    {
        config([
            'registration.turnstile.site_key' => 'site-key',
            'registration.turnstile.secret_key' => 'secret-key',
        ]);
        Http::fake([
            'https://challenges.cloudflare.com/*' => Http::response(['success' => true]),
        ]);

        $user = User::create([
            'name' => 'Website Customer',
            'email' => 'web-login-ok@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $user->markEmailAsVerified();

        $this->post('/login', [
            'email' => 'web-login-ok@example.com',
            'password' => 'Password123',
            'cf-turnstile-response' => 'token-from-widget',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_native_login_does_not_require_turnstile(): void
    {
        config([
            'registration.turnstile.site_key' => 'site-key',
            'registration.turnstile.secret_key' => 'secret-key',
        ]);
        Http::fake();

        $user = User::create([
            'name' => 'App Customer',
            'email' => 'native-login@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $user->markEmailAsVerified();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'native-login@example.com',
            'password' => 'Password123',
        ], ['X-MDelight-App' => 'android'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token']);

        Http::assertNothingSent();
    }

    public function test_home_keeps_categories_alongside_collections(): void
    {
        $category = Category::create([
            'name' => 'Cooking Oil',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        $first = $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Cooking Oil')
            ->assertJsonPath('categories.0.id', $category->id);

        $this->assertNotEmpty($first->json('revision'));

        $category->update(['name' => 'Oils']);

        $second = $this->getJson('/api/v1/home')->assertOk();
        $this->assertSame('Oils', $second->json('categories.0.name'));
        $this->assertNotSame($first->json('revision'), $second->json('revision'));
    }

    public function test_text_search_returns_every_match_unless_a_limit_is_requested(): void
    {
        $category = Category::create([
            'name' => 'Oils',
            'is_active' => true,
            'show_on_home' => true,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            Item::create([
                'pos_item_id' => (string) (5000 + $i),
                'name' => "Groundnut Oil 500 $i",
                'category_id' => $category->id,
                'cost_price' => 100,
                'selling_price' => 200 + $i,
                'quantity' => 4,
                'is_visible_online' => true,
            ]);
        }

        $this->getJson('/api/v1/search?q=oil')
            ->assertOk()
            ->assertJsonPath('mode', 'text')
            ->assertJsonPath('total', 12)
            ->assertJsonCount(12, 'items');

        $this->getJson('/api/v1/search?q=50')
            ->assertOk()
            ->assertJsonPath('mode', 'text')
            ->assertJsonPath('total', 12);

        $this->getJson('/api/v1/search?q=oil&limit=5')
            ->assertOk()
            ->assertJsonCount(5, 'items')
            ->assertJsonPath('total', 5);
    }

    public function test_verified_customer_can_login_with_email_and_password(): void
    {
        $user = User::create([
            'name' => 'Website Customer',
            'email' => 'website@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $user->markEmailAsVerified();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'Website@example.com',
            'password' => 'Password123',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'website@example.com')
            ->assertJsonStructure(['token']);
    }

    public function test_login_explains_unverified_email(): void
    {
        User::create([
            'name' => 'Pending',
            'email' => 'pending@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'pending@example.com',
            'password' => 'Password123',
        ])->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('requires_email_verification', true)
            ->assertJsonPath('message', 'Please verify your email address before continuing.');
    }

    public function test_login_explains_bad_credentials_and_deactivated_accounts(): void
    {
        $user = User::create([
            'name' => 'Customer',
            'email' => 'login@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);
        $user->markEmailAsVerified();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'WrongPass1',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'The provided credentials do not match our records.');

        $user->update(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'Password123',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Your account has been deactivated. Please contact support.');
    }

    public function test_home_includes_slideshow_and_hero_collections(): void
    {
        SlideshowImage::create([
            'path' => 'slides/hero.jpg',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $category = Category::create([
            'name' => 'Drinks',
            'is_active' => true,
        ]);
        $item = Item::create([
            'pos_item_id' => '1001',
            'name' => 'Cola 50cl',
            'category_id' => $category->id,
            'cost_price' => 100,
            'selling_price' => 200,
            'quantity' => 10,
            'is_visible_online' => true,
        ]);

        $collection = HeroCollection::create([
            'title' => 'House of Dukhan',
            'duration_seconds' => 30,
            'sort_order' => 1,
            'is_active' => true,
            'background_mode' => 'theme',
            'theme' => 'ocean',
        ]);
        HeroCollectionItem::create([
            'hero_collection_id' => $collection->id,
            'item_id' => $item->id,
            'sort_order' => 1,
        ]);

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('slideshow.0.image_url', fn ($url) => is_string($url) && str_contains($url, 'slides/hero.jpg'))
            ->assertJsonPath('hero_collections.0.title', 'House of Dukhan')
            ->assertJsonPath('hero_collections.0.items.0.id', $item->id)
            ->assertJsonPath('deals.0.quantity', 10)
            ->assertJsonStructure(['slideshow', 'hero_collections', 'categories', 'deals', 'recent_items']);
    }

    public function test_android_version_endpoint_is_public(): void
    {
        config([
            'android_app.version_code' => 10,
            'android_app.version_name' => '2.1.3',
            'android_app.apk_url' => 'https://mdelightsingerstores.com/downloads/mdelight-customer.apk',
            'android_app.force' => true,
            'android_app.changelog' => 'Bug fixes',
        ]);

        $this->getJson('/api/v1/app/android')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('version_code', 10)
            ->assertJsonPath('version_name', '2.1.3')
            ->assertJsonPath('apk_url', 'https://mdelightsingerstores.com/downloads/mdelight-customer.apk?v=10')
            ->assertJsonPath('force', true)
            ->assertJsonPath('changelog', 'Bug fixes');

        $cacheControl = (string) $this->getJson('/api/v1/app/android')->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
    }

    public function test_api_resend_verification_sends_mail_for_unverified_accounts(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Pending App User',
            'email' => 'pending-app@example.com',
            'password' => bcrypt('Password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/auth/resend-verification', [
            'email' => 'pending-app@example.com',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mail_sent', true);

        Notification::assertSentTo($user, \App\Notifications\VerifyEmail::class);
    }
}
