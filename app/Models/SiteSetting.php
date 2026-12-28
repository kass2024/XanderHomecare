<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    public const ID = 1;

    public const COLOR_SCHEMES = [
        'navy-gold' => [
            'name' => 'Navy & Gold',
            'description' => 'Deep navy, muted gold, and crisp near-white.',
            'theme_color' => '#132A56',
            'swatches' => ['#132A56', '#1E2848', '#C09A70', '#FEFEFE'],
        ],
        'fresh-modern' => [
            'name' => 'Fresh & Modern',
            'description' => 'Fresh green, rich magenta, light mint, and soft pink.',
            'theme_color' => '#16834B',
            'swatches' => ['#16834B', '#C21883', '#DDF5E5', '#FCE8F3'],
        ],
        'coastal-teal' => [
            'name' => 'Coastal Teal',
            'description' => 'Classic Xander Care teal, aqua, and warm sand gold.',
            'theme_color' => '#124E59',
            'swatches' => ['#124E59', '#2099B5', '#D4B483', '#F5F9FA'],
        ],
        'emerald-slate' => [
            'name' => 'Emerald & Slate',
            'description' => 'Calm botanical emerald, deep slate, and soft gold.',
            'theme_color' => '#0F6B52',
            'swatches' => ['#0F6B52', '#102A2E', '#E2B76E', '#F4FAF7'],
        ],
        'royal-plum' => [
            'name' => 'Royal Plum',
            'description' => 'Refined plum, midnight violet, and warm champagne.',
            'theme_color' => '#4C1D63',
            'swatches' => ['#4C1D63', '#261138', '#D6A96C', '#FAF6FC'],
        ],
    ];

    protected $fillable = ['content', 'hero_video'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    public static function current(): self
    {
        return self::query()->findOrFail(self::ID);
    }

    public function setting(string $key): mixed
    {
        return $this->content[$key] ?? config('care.'.$key);
    }

    public function telephone(): string
    {
        return '+'.preg_replace('/\D/', '', $this->setting('phone'));
    }

    public function whatsapp(): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', $this->setting('phone'));
    }

    public function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->setting('service_area'));
    }

    public function socialLinks(): array
    {
        $links = [
            ['label' => 'Instagram', 'icon' => 'instagram', 'url' => $this->setting('instagram')],
            ['label' => 'WhatsApp', 'icon' => 'message-circle', 'url' => $this->whatsapp()],
        ];

        foreach (config('care.social_profiles') as $key => $profile) {
            if ($url = $this->setting($key)) {
                $links[] = ['label' => $profile['label'], 'icon' => $profile['icon'], 'url' => $url];
            }
        }

        return $links;
    }

    public function videoUrl(): ?string
    {
        if (! $this->setting('video_enabled')) {
            return null;
        }

        return $this->hero_video
            ? route('media.hero', ['video' => $this->hero_video])
            : asset('video/'.HomepageItem::STOCK_VIDEO['companion']);
    }

    public function homepageCopy(): array
    {
        $defaults = [];
        foreach (config('homepage.copy') as $group) {
            foreach ($group as $key => [, $value]) {
                $defaults[$key] = $value;
            }
        }

        return array_replace($defaults, $this->content['homepage_copy'] ?? []);
    }

    public function showsOnHomepage(string $section): bool
    {
        return (bool) ($this->content['homepage_sections'][$section] ?? true);
    }

    public function homepagePhoto(string $field, ?string $fallback = null): ?string
    {
        $upload = $this->content['homepage_photos'][$field] ?? null;

        return $upload ? route('media.home-photo', [$field, basename($upload)]) : $fallback;
    }

    public function services(): array
    {
        return array_replace_recursive(config('care.services'), $this->content['services'] ?? []);
    }

    public function navigation(): array
    {
        $items = array_replace_recursive(config('care.navigation'), $this->content['navigation'] ?? []);
        uasort($items, fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return $items;
    }

    public function colorScheme(): string
    {
        $scheme = (string) ($this->content['color_scheme'] ?? 'navy-gold');

        return array_key_exists($scheme, self::COLOR_SCHEMES) ? $scheme : 'navy-gold';
    }

    public function themeColor(): string
    {
        return self::COLOR_SCHEMES[$this->colorScheme()]['theme_color'];
    }
}
