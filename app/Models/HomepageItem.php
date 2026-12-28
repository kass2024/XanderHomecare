<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HomepageItem extends Model
{
    public const STOCK_VIDEO = [
        'companion' => 'care-companionship-stream-v2.mp4',
        'meal-preparation' => 'meal-preparation-stream-v2.mp4',
        'daily-support' => 'daily-support-stream-v2.mp4',
    ];

    protected $fillable = [
        'type', 'title', 'label', 'summary', 'link_label', 'url', 'image', 'image_alt',
        'video', 'seconds', 'position', 'published', 'event_date', 'publish_from', 'publish_until',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'event_date' => 'date',
            'publish_from' => 'datetime',
            'publish_until' => 'datetime',
        ];
    }

    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query->where('published', true)
            ->where(fn (Builder $q) => $q->whereNull('publish_from')->orWhere('publish_from', '<=', $now))
            ->where(fn (Builder $q) => $q->whereNull('publish_until')->orWhere('publish_until', '>', $now));
    }

    public function publicationStatus(): string
    {
        if (! $this->published) {
            return 'Draft';
        }
        if ($this->publish_until?->isPast()) {
            return 'Ended';
        }
        if ($this->publish_from?->isFuture()) {
            return 'Scheduled';
        }

        return 'Published';
    }

    public function imageUrl(?int $width = null): ?string
    {
        if (! $this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'home-content/')) {
            return route('media.home-item', [$this, 'image', basename($this->image)]);
        }

        if ($width && str_ends_with($this->image, '.webp')) {
            $resized = substr($this->image, 0, -5).'-'.$width.'w.webp';
            if (is_file(public_path($resized))) {
                return asset($resized);
            }
        }

        return asset($this->image);
    }

    public function videoUrl(): ?string
    {
        if (! $this->video) {
            return null;
        }

        return isset(self::STOCK_VIDEO[$this->video])
            ? asset('video/'.self::STOCK_VIDEO[$this->video])
            : route('media.home-item', [$this, 'video', basename($this->video)]);
    }
}
