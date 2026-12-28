<?php

use App\Support\SurveyDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('audience', 40);
            $table->string('prefix', 6);
            $table->string('title', 80);
            $table->string('summary', 240);
            $table->string('cta', 60);
            $table->string('duration', 40)->default('3–5 minutes');
            $table->string('icon', 40);
            $table->string('notice', 300);
            $table->string('confirmation', 500);
            $table->unsignedInteger('target')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('active')->default(true);
            $table->json('questions');
            $table->timestamps();
        });

        Schema::create('survey_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 60)->unique();
            $table->foreignId('survey_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('survey_responses', function (Blueprint $table): void {
            $table->id();
            $table->string('response_id', 24)->unique();
            $table->string('submission_token', 64)->unique();
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('survey_version');
            $table->timestamp('submitted_at')->index();
            $table->string('source', 120)->nullable();
            $table->string('county', 120)->nullable()->index();
            $table->string('city', 100)->nullable()->index();
            $table->string('zip', 5)->nullable()->index();
            $table->json('answers');
            $table->boolean('consent');
            $table->timestamp('consent_at');
            $table->timestamp('consent_withdrawn_at')->nullable();
            $table->string('name', 120)->nullable();
            $table->string('email', 254)->nullable();
            $table->string('phone', 32)->nullable();
            $table->foreignId('survey_campaign_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 10)->nullable();
            $table->boolean('excluded')->default(false);
            $table->string('follow_up_owner', 80)->nullable();
            $table->date('follow_up_due')->nullable();
            $table->string('follow_up_status', 30)->nullable();
            $table->text('follow_up_notes')->nullable();
            $table->date('last_contacted_on')->nullable();
            $table->timestamps();
        });

        Schema::create('survey_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('detail', 300)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        foreach (SurveyDefaults::all() as $slug => $survey) {
            DB::table('surveys')->insert([
                ...$survey,
                'slug' => $slug,
                'questions' => json_encode($survey['questions'], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (['survey_audits', 'survey_responses', 'survey_campaigns', 'surveys'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
