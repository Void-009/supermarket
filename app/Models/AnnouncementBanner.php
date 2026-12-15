<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AnnouncementBanner extends Model
{
    public const CRAWL_SPEEDS = [
        'very_slow' => ['label' => 'Very slow', 'pixels' => 12],
        'slow' => ['label' => 'Slow', 'pixels' => 18],
        'medium' => ['label' => 'Medium', 'pixels' => 24],
        'fast' => ['label' => 'Fast', 'pixels' => 48],
        'very_fast' => ['label' => 'Very fast', 'pixels' => 80],
    ];

    protected $fillable = [
        'text',
        'background_color',
        'text_color',
        'image_path',
        'link_url',
        'duration_seconds',
        'crawl_speed',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'duration_seconds' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public static function normalizeSpeed(?string $speed): string
    {
        return array_key_exists((string) $speed, self::CRAWL_SPEEDS) ? $speed : 'medium';
    }

    public static function pixels(?string $speed): int
    {
        return self::CRAWL_SPEEDS[self::normalizeSpeed($speed)]['pixels'];
    }

    public static function speedLabel(?string $speed): string
    {
        return self::CRAWL_SPEEDS[self::normalizeSpeed($speed)]['label'];
    }

    public function scopePlaying(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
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

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function toPublicArray(): array
    {
        return [
            'text' => (string) ($this->text ?? ''),
            'background_color' => $this->background_color ?: '#10b981',
            'text_color' => $this->text_color ?: '#ffffff',
            'image_url' => $this->imageUrl(),
            'link_url' => $this->link_url,
            'duration_seconds' => min(86399, max(2, (int) $this->duration_seconds)),
            'crawl_speed' => self::normalizeSpeed($this->crawl_speed),
            'crawl_pixels' => self::pixels($this->crawl_speed),
        ];
    }
}
