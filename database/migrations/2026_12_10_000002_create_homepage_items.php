<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_items', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16);
            $table->string('title', 150);
            $table->string('label', 50)->nullable();
            $table->text('summary')->nullable();
            $table->string('link_label', 50)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('image')->nullable();
            $table->string('image_alt', 180)->nullable();
            $table->string('video')->nullable();
            $table->unsignedSmallInteger('seconds')->nullable();
            $table->unsignedSmallInteger('position')->default(10);
            $table->boolean('published')->default(false);
            $table->date('event_date')->nullable();
            $table->timestamp('publish_from')->nullable();
            $table->timestamp('publish_until')->nullable();
            $table->timestamps();
            $table->index(['type', 'published', 'position']);
        });

        foreach (require database_path('data/homepage-items.php') as $item) {
            DB::table('homepage_items')->insert($item + [
                'published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_items');
    }
};
