<?php

namespace Tests\Feature;

use App\Models\AnnouncementBanner;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementBannerTest extends TestCase
{
    use RefreshDatabase;

    private function staff(array $permissions = ['manage_categories' => true]): User
    {
        return User::create([
            'name' => 'Staff',
            'email' => 'banner-staff@test.com',
            'password' => 'Password123',
            'role' => 'admin',
            'is_active' => true,
            'permissions' => $permissions,
        ]);
    }

    public function test_shop_scrolls_the_default_message_until_an_advert_is_on(): void
    {
        AnnouncementBanner::create([
            'text' => 'This one is switched off',
            'background_color' => '#111111',
            'text_color' => '#ffffff',
            'duration_seconds' => 6,
            'sort_order' => 1,
            'is_active' => false,
        ]);

        $response = $this->get(route('faqs'));

        $response->assertOk();
        $response->assertSee('Shop quality products at unbeatable prices!', false);
        $response->assertSee('advert-marquee', false);
        $response->assertSee('advert-ltr', false);
        $response->assertDontSee('This one is switched off', false);
    }

    public function test_an_active_advert_replaces_the_default_and_keeps_its_play_time(): void
    {
        AnnouncementBanner::create([
            'text' => 'Rice sale this weekend',
            'background_color' => '#b45309',
            'text_color' => '#ffffff',
            'duration_seconds' => 4,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        AnnouncementBanner::create([
            'text' => 'Second advert waits its turn',
            'background_color' => '#1d4ed8',
            'text_color' => '#ffffff',
            'duration_seconds' => 9,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $html = $this->get(route('faqs'))->assertOk()->getContent();

        $this->assertStringContainsString('Rice sale this weekend', $html);
        $this->assertStringContainsString('Second advert waits its turn', $html);
        $this->assertStringContainsString('duration_seconds\\u0022:4', $html);
        $this->assertStringContainsString('duration_seconds\\u0022:9', $html);
        $this->assertLessThan(
            strpos($html, 'Second advert waits its turn'),
            strpos($html, 'Rice sale this weekend')
        );
    }

    public function test_admin_can_save_toggle_and_update_an_advert(): void
    {
        Storage::fake('public');
        $staff = $this->staff();

        $this->actingAs($staff)->post(route('admin.announcement-banners.store'), [
            'text' => 'Fresh bread every morning',
            'background_color' => '#10b981',
            'text_color' => '#ffffff',
            'duration_seconds' => 12,
            'sort_order' => 1,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('strip.jpg', 800, 80),
        ])->assertRedirect(route('admin.announcement-banners.index'));

        $banner = AnnouncementBanner::first();
        $this->assertNotNull($banner);
        $this->assertTrue($banner->is_active);
        $this->assertSame(12, $banner->duration_seconds);
        $this->assertNotNull($banner->image_path);
        Storage::disk('public')->assertExists($banner->image_path);

        $this->actingAs($staff)
            ->post(route('admin.announcement-banners.toggle', $banner))
            ->assertRedirect(route('admin.announcement-banners.index'));

        $this->assertFalse($banner->fresh()->is_active);

        $this->actingAs($staff)->put(route('admin.announcement-banners.update', $banner), [
            'text' => 'Fresh bread until noon',
            'background_color' => '#047857',
            'text_color' => '#ffffff',
            'duration_seconds' => 5,
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.announcement-banners.index'));

        $banner->refresh();
        $this->assertSame('Fresh bread until noon', $banner->text);
        $this->assertSame(5, $banner->duration_seconds);

        $this->actingAs($staff)->put(route('admin.announcement-banners.update', $banner), [
            'text' => 'Fresh bread until noon',
            'background_color' => '#047857',
            'text_color' => '#ffffff',
            'duration_hours' => 1,
            'duration_minutes' => 2,
            'duration_seconds' => 3,
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.announcement-banners.index'));

        $this->assertSame(3723, $banner->fresh()->duration_seconds);
        $this->assertSame('1h 2m 3s', $banner->fresh()->durationLabel());
        $this->assertTrue($banner->is_active);
        $this->assertNotNull($banner->image_path);
    }

    public function test_admin_can_choose_how_fast_the_words_crawl(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->post(route('admin.announcement-banners.speed'), [
            'crawl_speed' => 'slow',
        ])->assertRedirect(route('admin.announcement-banners.index'));

        $this->assertSame('slow', Setting::get('announcement_crawl_speed'));

        $html = $this->get(route('faqs'))->assertOk()->getContent();
        $this->assertStringContainsString('crawl_pixels\\u0022:18', $html);

        $this->actingAs($staff)->post(route('admin.announcement-banners.store'), [
            'text' => 'Slow rice advert',
            'background_color' => '#10b981',
            'text_color' => '#ffffff',
            'duration_seconds' => 8,
            'crawl_speed' => 'very_slow',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.announcement-banners.index'));

        $banner = AnnouncementBanner::first();
        $this->assertSame('very_slow', $banner->crawl_speed);
        $this->assertSame(12, $banner->toPublicArray()['crawl_pixels']);

        $playing = $this->get(route('faqs'))->assertOk()->getContent();
        $this->assertStringContainsString('crawl_pixels\\u0022:12', $playing);
    }

    public function test_staff_without_permission_cannot_manage_adverts(): void
    {
        $staff = $this->staff([]);

        $this->actingAs($staff)
            ->get(route('admin.announcement-banners.index'))
            ->assertForbidden();
    }
}
