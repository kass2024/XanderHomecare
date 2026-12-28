<?php

namespace App\Support;

use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Support\Collection;

class SurveyReport
{
    private Collection $bySlug;

    public function __construct(public Collection $surveys, public Collection $responses)
    {
        $slugs = $surveys->pluck('slug', 'id');
        $this->bySlug = $responses->groupBy(fn (SurveyResponse $r) => $slugs[$r->survey_id]);
    }

    public function of(string $slug): Collection
    {
        return $this->bySlug->get($slug, collect());
    }

    public function survey(string $slug): Survey
    {
        return $this->surveys->firstWhere('slug', $slug);
    }

    public function totals(): array
    {
        return $this->surveys->map(fn (Survey $s) => [
            'survey' => $s,
            'count' => $this->of($s->slug)->count(),
            'contactable' => $this->of($s->slug)->filter->isContactable()->count(),
            'progress' => $s->target ? $this->of($s->slug)->count() / $s->target : null,
        ])->values()->all();
    }

    /**
     * Count selections for a choice question. Multi-select shares use all responses; single-choice shares use answered responses.
     */
    public function distribution(string $slug, string $key, bool $sorted = false): array
    {
        $question = $this->survey($slug)->question($key);
        $rows = $this->of($slug);
        $counts = array_fill_keys($question['options'] ?? [], 0);
        $answered = 0;
        foreach ($rows as $row) {
            $value = $row->answer($key);
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $answered++;
            foreach ((array) $value as $choice) {
                $counts[$choice] = ($counts[$choice] ?? 0) + 1;
            }
        }
        if ($sorted) {
            arsort($counts);
        }
        $base = ($question['type'] ?? '') === 'multi' ? $rows->count() : $answered;

        return [
            'label' => $question['label'] ?? $key,
            'total' => $rows->count(),
            'answered' => $answered,
            'blank' => $rows->count() - $answered,
            'rows' => collect($counts)->map(fn (int $n, $label) => ['label' => (string) $label, 'count' => $n, 'share' => $base ? $n / $base : null])->values()->all(),
        ];
    }

    public function average(string $slug, string $key): array
    {
        $values = $this->of($slug)->map(fn ($r) => $r->answer($key))->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (float) $v);

        return ['count' => $values->count(), 'average' => $values->isEmpty() ? null : round($values->avg(), 2)];
    }

    public function geography(string $field): array
    {
        $slugs = $this->surveys->pluck('slug')->all();
        $ids = $this->surveys->pluck('slug', 'id');
        $table = [];
        if ($field === 'county') {
            foreach ([...config('surveys.counties'), 'Other / outside area', 'Not sure'] as $county) {
                $table[$county] = ['label' => $county, 'counts' => array_fill_keys($slugs, 0), 'total' => 0];
            }
        }
        foreach ($this->responses as $row) {
            $value = $row->{$field};
            if ($value === null || $value === '') {
                continue;
            }
            $key = mb_strtolower($value);
            $key = $field === 'county' ? $value : $key;
            $table[$key] ??= ['label' => $value, 'counts' => array_fill_keys($slugs, 0), 'total' => 0];
            $table[$key]['counts'][$ids[$row->survey_id]]++;
            $table[$key]['total']++;
        }
        if ($field !== 'county') {
            uasort($table, fn ($a, $b) => $b['total'] <=> $a['total'] ?: strcmp($a['label'], $b['label']));
        }

        return array_values($table);
    }

    public function interestedInvestors(): int
    {
        return $this->of('investors')->filter(fn ($r) => in_array($r->answer('interest'), ['Very interested', 'Somewhat interested'], true))->count();
    }

    public function followUps(): Collection
    {
        return $this->responses->filter(fn ($r) => $r->isContactable() || $r->consent_withdrawn_at)->values();
    }

    public static function percent(?float $value): string
    {
        return $value === null ? 'n.a.' : round($value * 100).'%';
    }
}
