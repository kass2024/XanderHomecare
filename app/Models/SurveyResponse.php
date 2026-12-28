<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyResponse extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'consent' => 'boolean',
            'excluded' => 'boolean',
            'submitted_at' => 'datetime',
            'consent_at' => 'datetime',
            'consent_withdrawn_at' => 'datetime',
            'follow_up_due' => 'date',
            'last_contacted_on' => 'date',
        ];
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(SurveyCampaign::class, 'survey_campaign_id');
    }

    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        $zone = config('surveys.timezone');
        if (! empty($filters['category'])) {
            $query->whereHas('survey', fn (Builder $q) => $q->where('slug', $filters['category']));
        }
        if (! empty($filters['county'])) {
            $query->where('county', $filters['county']);
        }
        if (! empty($filters['city'])) {
            $query->whereRaw('lower(city) = ?', [mb_strtolower(trim($filters['city']))]);
        }
        if (! empty($filters['zip'])) {
            $query->where('zip', $filters['zip']);
        }
        if (! empty($filters['campaign'])) {
            $query->where('survey_campaign_id', $filters['campaign']);
        }
        if (! empty($filters['from'])) {
            $query->where('submitted_at', '>=', CarbonImmutable::parse($filters['from'], $zone)->startOfDay()->utc());
        }
        if (! empty($filters['to'])) {
            $query->where('submitted_at', '<=', CarbonImmutable::parse($filters['to'], $zone)->endOfDay()->utc());
        }
        if (empty($filters['include_excluded'])) {
            $query->where('excluded', false);
        }

        return $query;
    }

    public function scopeContactable(Builder $query): Builder
    {
        return $query->where('consent', true)->where(fn (Builder $q) => $q->whereNotNull('email')->orWhereNotNull('phone'));
    }

    public function isContactable(): bool
    {
        return $this->consent && ($this->email || $this->phone);
    }

    public function answer(string $key): mixed
    {
        return match ($key) {
            'county', 'city', 'zip', 'source' => $this->{$key},
            default => $this->answers[$key] ?? null,
        };
    }

    public function localTime(): CarbonImmutable
    {
        return CarbonImmutable::instance($this->submitted_at)->setTimezone(config('surveys.timezone'));
    }

    public function followUpFlag(): string
    {
        $status = $this->follow_up_status;
        if (in_array($status, ['Do not contact', 'Withdrawn'], true) || ! $this->isContactable()) {
            return 'Do not contact';
        }
        if ($status === 'Closed') {
            return 'Closed';
        }
        if (! $this->follow_up_owner || ! $this->follow_up_due || ! $status) {
            return 'Assign owner/date/status';
        }

        return $this->follow_up_due->toDateString() < now(config('surveys.timezone'))->toDateString() ? 'Overdue' : 'Open';
    }
}
