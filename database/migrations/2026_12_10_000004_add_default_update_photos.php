<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PHOTOS = [
        'Get email updates as we prepare to open' => ['images/home-care-small.webp', ''],
        'Explore our planned nonmedical services' => ['images/homepage/meal-preparation.webp', ''],
        'What to ask before arranging care' => ['images/homepage/everyday-support.webp', ''],
        'Express interest in future caregiving opportunities' => ['images/care-companionship-poster.webp', ''],
    ];

    public function up(): void
    {
        foreach (self::PHOTOS as $title => [$image, $alt]) {
            DB::table('homepage_items')->where('type', 'update')->where('title', $title)->whereNull('image')
                ->update(['image' => $image, 'image_alt' => $alt]);
        }
    }

    public function down(): void
    {
        foreach (self::PHOTOS as $title => [$image, $alt]) {
            DB::table('homepage_items')->where('type', 'update')->where('title', $title)
                ->where('image', $image)->where('image_alt', $alt)->update(['image' => null, 'image_alt' => null]);
        }
    }
};
