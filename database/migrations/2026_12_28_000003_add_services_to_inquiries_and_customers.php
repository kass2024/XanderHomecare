<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['inquiries', 'customers'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->json('services')->nullable());
            DB::table($name)->whereNotNull('service')->orderBy('id')->each(function (object $row) use ($name): void {
                DB::table($name)->where('id', $row->id)->update(['services' => json_encode([$row->service])]);
            });
        }
    }

    public function down(): void
    {
        foreach (['inquiries', 'customers'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('services'));
        }
    }
};
