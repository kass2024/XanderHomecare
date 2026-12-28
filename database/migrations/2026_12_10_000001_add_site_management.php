<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('site_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('content');
            $table->uuid('hero_video')->nullable();
            $table->timestamps();
        });

        DB::table('site_settings')->insert([
            'id' => 1,
            'content' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('inquiries', function (Blueprint $table): void {
            $table->string('status', 24)->default('new')->index();
            $table->text('internal_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'internal_note']);
        });

        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('users');
    }
};
