<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PREVIOUS = [
        'label' => 'Launch updates',
        'title' => 'Know when care becomes available.',
        'summary' => 'Our nonmedical home care is in development. Share your email if you’d like to hear about launch milestones and planned service areas.',
        'url' => '/contact?type=launch',
        'link_label' => 'Ask for Updates',
    ];

    private const PUBLICITY = [
        'label' => 'Xander Care',
        'title' => 'Explore planned home care',
        'summary' => 'Companionship, meal support, and everyday help for Bay Area families.',
        'url' => '/services',
        'link_label' => 'Explore Services',
    ];

    public function up(): void
    {
        $this->replace(self::PREVIOUS, self::PUBLICITY);
    }

    public function down(): void
    {
        $this->replace(self::PUBLICITY, self::PREVIOUS);
    }

    private function replace(array $original, array $replacement): void
    {
        DB::table('homepage_items')->where('type', 'banner')->where($original)
            ->update($replacement + ['updated_at' => now()]);
    }
};
