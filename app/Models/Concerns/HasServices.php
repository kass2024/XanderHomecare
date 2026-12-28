<?php

namespace App\Models\Concerns;

use App\Models\SiteSetting;

trait HasServices
{
    public function serviceSlugs(): array
    {
        if (is_array($this->services)) {
            return $this->services;
        }

        return $this->service ? [$this->service] : [];
    }

    public function serviceTitles(SiteSetting $site): array
    {
        $catalog = $site->services();

        return array_map(fn (string $slug): string => $catalog[$slug]['title'] ?? $slug, $this->serviceSlugs());
    }

    public static function serviceAttributes(array $slugs): array
    {
        $slugs = array_values(array_unique($slugs));

        return ['services' => $slugs, 'service' => $slugs[0] ?? null];
    }
}
