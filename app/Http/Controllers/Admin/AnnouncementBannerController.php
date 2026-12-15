<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnnouncementBanner;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AnnouncementBannerController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeBanner();

        $banners = AnnouncementBanner::orderBy('sort_order')->orderBy('id')->get();
        $editing = null;
        if ($request->filled('edit')) {
            $editing = $banners->firstWhere('id', (int) $request->query('edit'));
        }
        $defaultCrawlSpeed = AnnouncementBanner::normalizeSpeed(
            Setting::get('announcement_crawl_speed', 'medium')
        );

        return view('admin.announcement-banners.index', compact('banners', 'editing', 'defaultCrawlSpeed'));
    }

    public function updateSpeed(Request $request)
    {
        $this->authorizeBanner();

        $data = $request->validate([
            'crawl_speed' => 'required|in:'.implode(',', array_keys(AnnouncementBanner::CRAWL_SPEEDS)),
        ]);

        Setting::set('announcement_crawl_speed', $data['crawl_speed'], 'banner');

        return redirect()
            ->route('admin.announcement-banners.index')
            ->with('success', 'Crawl speed saved. The usual message now moves at '.AnnouncementBanner::speedLabel($data['crawl_speed']).'.');
    }

    public function store(Request $request)
    {
        $this->authorizeBanner();

        $data = $this->validated($request);
        $data['image_path'] = $this->storeImage($request);
        $data['sort_order'] = $data['sort_order'] ?? ((int) AnnouncementBanner::max('sort_order') + 1);

        AnnouncementBanner::create($data);

        return redirect()
            ->route('admin.announcement-banners.index')
            ->with('success', 'Advert saved. Turn it on to play it in the top banner.');
    }

    public function update(Request $request, AnnouncementBanner $announcementBanner)
    {
        $this->authorizeBanner();

        $data = $this->validated($request, $announcementBanner);

        if ($request->boolean('remove_image') && $announcementBanner->image_path) {
            Storage::disk('public')->delete($announcementBanner->image_path);
            $data['image_path'] = null;
        }

        if ($request->hasFile('image')) {
            if ($announcementBanner->image_path) {
                Storage::disk('public')->delete($announcementBanner->image_path);
            }
            $data['image_path'] = $this->storeImage($request);
        }

        $announcementBanner->update($data);

        return redirect()
            ->route('admin.announcement-banners.index')
            ->with('success', 'Advert updated.');
    }

    public function toggle(AnnouncementBanner $announcementBanner)
    {
        $this->authorizeBanner();

        $announcementBanner->update(['is_active' => ! $announcementBanner->is_active]);

        return redirect()
            ->route('admin.announcement-banners.index')
            ->with('success', $announcementBanner->is_active ? 'Advert is on.' : 'Advert is off.');
    }

    public function destroy(AnnouncementBanner $announcementBanner)
    {
        $this->authorizeBanner();

        if ($announcementBanner->image_path) {
            Storage::disk('public')->delete($announcementBanner->image_path);
        }

        $announcementBanner->delete();

        return redirect()
            ->route('admin.announcement-banners.index')
            ->with('success', 'Advert deleted.');
    }

    private function authorizeBanner(): void
    {
        abort_unless(auth()->user()?->hasPermission('manage_categories'), 403);
    }

    private function validated(Request $request, ?AnnouncementBanner $existing = null): array
    {
        $data = $request->validate([
            'text' => 'nullable|string|max:180',
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'link_url' => 'nullable|url|max:500',
            'duration_hours' => 'nullable|integer|min:0|max:23',
            'duration_minutes' => 'nullable|integer|min:0|max:59',
            'duration_seconds' => 'nullable|integer|min:0|max:59',
            'crawl_speed' => 'nullable|in:'.implode(',', array_keys(AnnouncementBanner::CRAWL_SPEEDS)),
            'sort_order' => 'nullable|integer|min:0|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        $text = trim((string) ($data['text'] ?? ''));
        $keepsImage = $existing
            && $existing->image_path
            && ! $request->boolean('remove_image')
            && ! $request->hasFile('image');
        $hasImage = $request->hasFile('image') || $keepsImage;

        if ($text === '' && ! $hasImage) {
            throw ValidationException::withMessages([
                'text' => 'Write the advert, or upload a background image.',
            ]);
        }

        $totalSeconds = ((int) ($data['duration_hours'] ?? 0) * 3600)
            + ((int) ($data['duration_minutes'] ?? 0) * 60)
            + (int) ($data['duration_seconds'] ?? 0);

        if ($totalSeconds < 2) {
            throw ValidationException::withMessages([
                'duration_seconds' => 'Show the advert for at least 2 seconds.',
            ]);
        }

        return [
            'text' => $text === '' ? null : $text,
            'background_color' => $data['background_color'],
            'text_color' => $data['text_color'],
            'link_url' => ($data['link_url'] ?? null) ?: null,
            'duration_seconds' => $totalSeconds,
            'crawl_speed' => AnnouncementBanner::normalizeSpeed($data['crawl_speed'] ?? null),
            'sort_order' => (int) ($data['sort_order'] ?? ($existing->sort_order ?? 0)),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('banners', 'public');
    }
}
