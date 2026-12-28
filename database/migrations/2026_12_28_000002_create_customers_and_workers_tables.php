<?php

use App\Models\Inquiry;
use App\Support\PeopleDirectory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 254)->unique();
            $table->string('phone', 32)->nullable();
            $table->string('location', 100)->nullable();
            $table->string('role', 24)->default('caregiver');
            $table->string('status', 24)->default('applicant')->index();
            $table->string('availability', 120)->nullable();
            $table->date('start_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 254)->unique();
            $table->string('phone', 32)->nullable();
            $table->string('location', 100)->nullable();
            $table->string('service', 40)->nullable();
            $table->string('status', 24)->default('lead')->index();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
            $table->date('follow_up_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('inquiries', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('worker_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('email_messages', function (Blueprint $table): void {
            $table->index('recipient');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Inquiry::query()->orderBy('id')->each(fn (Inquiry $inquiry) => PeopleDirectory::record($inquiry));
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('last_login_at'));
        Schema::table('email_messages', fn (Blueprint $table) => $table->dropIndex(['recipient']));
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('worker_id');
        });
        Schema::dropIfExists('customers');
        Schema::dropIfExists('workers');
    }
};
