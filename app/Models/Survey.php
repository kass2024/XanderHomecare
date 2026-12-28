<?php

namespace App\Models;

use App\Support\SurveyDefaults;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Survey extends Model
{
    public const TYPES = ['single' => 'Single choice', 'multi' => 'Multiple choice', 'text' => 'Free text', 'number' => 'USD amount'];

    public const LOCKED = ['county', 'city', 'zip', 'interest', 'source'];

    public const RESERVED = ['response_id', 'submitted_at', 'survey_version', 'consent', 'name', 'email', 'phone', 'campaign', 'channel', 'audience'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['questions' => 'array', 'active' => 'boolean', 'target' => 'integer', 'version' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function activeQuestions(): array
    {
        return array_values(array_filter($this->questions, fn (array $q): bool => (bool) ($q['active'] ?? true)));
    }

    public function question(string $key): ?array
    {
        foreach ($this->questions as $question) {
            if ($question['key'] === $key) {
                return $question;
            }
        }

        return null;
    }

    public function sections(): array
    {
        $sections = [];
        foreach ($this->activeQuestions() as $question) {
            $sections[$question['section']][] = $question;
        }

        return $sections;
    }

    public function versionLabel(): string
    {
        return '1.'.($this->version - 1);
    }

    public function exportColumns(): array
    {
        $default = array_column(SurveyDefaults::all()[$this->slug]['questions'] ?? [], 'key');
        $default = array_values(array_diff($default, ['source']));
        $extra = array_values(array_diff(array_column($this->questions, 'key'), $default, ['source']));

        return ['response_id', 'submitted_at', 'survey_version', 'source', ...$default, 'consent', 'name', 'email', 'phone', ...$extra];
    }

    public function saveQuestions(array $questions): void
    {
        $this->questions = array_values($questions);
        $this->version++;
        $this->save();
    }
}
