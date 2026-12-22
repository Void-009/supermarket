<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class HeroCollection extends Model
{
    public const THEMES = [
        'emerald' => 'Emerald',
        'sky' => 'Sky',
        'sunset' => 'Sunset',
        'elegant' => 'Elegant',
        'ocean' => 'Ocean',
        'neon' => 'Neon',
        'stars' => 'Stars',
        'space' => 'Space',
    ];

    protected $fillable = [
        'title',
        'duration_seconds',
        'sort_order',
        'is_active',
        'background_mode',
        'theme',
        'background_color',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'duration_seconds' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $collection) {
            if ($collection->image_path) {
                Storage::disk('public')->delete($collection->image_path);
            }
        });
    }

    public function rows(): HasMany
    {
        return $this->hasMany(HeroCollectionItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function displayTitle(): string
    {
        $title = trim((string) $this->title);

        return $title !== '' ? $title : 'Untitled';
    }

    public function durationLabel(): string
    {
        $total = max(0, (int) $this->duration_seconds);
        $hours = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);
        $seconds = $total % 60;
        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours.'h';
        }
        if ($minutes > 0) {
            $parts[] = $minutes.'m';
        }
        if ($seconds > 0 || $parts === []) {
            $parts[] = $seconds.'s';
        }

        return implode(' ', $parts);
    }

    public function ink(): string
    {
        if ($this->background_mode === 'image') {
            return 'light';
        }
        if ($this->background_mode === 'color') {
            return self::hexIsDark((string) $this->background_color) ? 'light' : 'dark';
        }

        return in_array($this->theme, ['neon', 'stars', 'space', 'ocean'], true) ? 'light' : 'dark';
    }

    public static function hexIsDark(string $hex): bool
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return false;
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $luma = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;

        return $luma < 0.55;
    }

    public function storefrontItems(): Collection
    {
        $orderedIds = $this->relationLoaded('rows')
            ? $this->rows->pluck('item_id')
            : $this->rows()->pluck('item_id');

        if ($orderedIds->isEmpty()) {
            return collect();
        }

        $items = Item::visible()->whereIn('id', $orderedIds)->get()->keyBy('id');

        return $orderedIds
            ->map(fn ($id) => $items->get($id))
            ->filter()
            ->values();
    }

    public function toStorefront(): ?array
    {
        $items = $this->storefrontItems();
        if ($items->isEmpty()) {
            return null;
        }

        return [
            'id' => $this->id,
            'title' => $this->displayTitle(),
            'duration_seconds' => min(86399, max(5, (int) $this->duration_seconds)),
            'url' => route('collection.show', $this),
            'look' => [
                'mode' => $this->background_mode,
                'theme' => $this->theme ?: 'emerald',
                'color' => $this->background_color,
                'image' => $this->image_path ? PublicImage::url($this->image_path, 960) : null,
                'ink' => $this->ink(),
            ],
            'items' => $items->map(fn (Item $item) => [
                'id' => $item->id,
                'name' => $item->display_name,
                'price' => '₦'.number_format($item->effectivePrice(), 0),
                'image' => $item->image_url ? PublicImage::url($item->image_url, 192) : null,
                'url' => route('shop.show', $item->slug),
            ])->values(),
        ];
    }

    public static function playingPayload(): array
    {
        return static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('rows')
            ->get()
            ->map(fn (self $collection) => $collection->toStorefront())
            ->filter()
            ->values()
            ->all();
    }
}
