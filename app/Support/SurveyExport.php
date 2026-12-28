<?php

namespace App\Support;

use App\Models\Survey;
use App\Models\SurveyResponse;

class SurveyExport
{
    public static function columns(Survey $survey, bool $contacts): array
    {
        $columns = $survey->exportColumns();

        return $contacts ? $columns : array_values(array_diff($columns, ['name', 'email', 'phone']));
    }

    public static function row(Survey $survey, SurveyResponse $response, array $columns): array
    {
        return array_map(function (string $column) use ($survey, $response) {
            return match ($column) {
                'response_id' => $response->response_id,
                'submitted_at' => $response->localTime(),
                'survey_version' => '1.'.($response->survey_version - 1),
                'consent' => $response->consent ? 'Yes' : 'No',
                'name', 'email', 'phone' => $response->{$column},
                default => self::value($response->answer($column), $survey->question($column)['type'] ?? null),
            };
        }, $columns);
    }

    private static function value(mixed $value, ?string $type): mixed
    {
        if ($value === null || $value === []) {
            return null;
        }
        if (is_array($value)) {
            return '|'.implode('|', $value).'|';
        }
        if ($type === 'number' && is_numeric($value)) {
            return (float) $value;
        }

        return (string) $value;
    }

    public static function csvSafe(mixed $value): string
    {
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    public static function workbook(SurveyReport $report, bool $contacts, string $scope): string
    {
        $book = new XlsxWorkbook;
        $totals = $report->totals();
        $price = $report->average('families', 'price_exact');
        $wage = $report->average('caregivers', 'wage_exact');
        $followUps = $report->followUps();

        $rows = [['Audience', 'Responses', 'Contactable opt-ins', 'Research target', 'Progress']];
        foreach ($totals as $t) {
            $rows[] = [$t['survey']->audience, $t['count'], $t['contactable'], $t['survey']->target, XlsxWorkbook::percent($t['progress'])];
        }
        $count = array_sum(array_column($totals, 'count'));
        $target = $report->surveys->sum('target');
        $rows[] = ['Total', $count, array_sum(array_column($totals, 'contactable')), $target, XlsxWorkbook::percent($target ? $count / $target : null)];
        $rows[] = [];
        $header = count($rows);
        $rows[] = ['Key indicators', 'Result', 'Sample size'];
        $rows[] = ['Average exact family rate / hour', $price['average'] ?? 'n.a.', $price['count']];
        $rows[] = ['Average exact caregiver pay / hour', $wage['average'] ?? 'n.a.', $wage['count']];
        $rows[] = ['Interested investors (very/somewhat)', $report->interestedInvestors()];
        $rows[] = ['Follow-ups overdue', $followUps->filter(fn ($r) => $r->followUpFlag() === 'Overdue')->count()];
        $rows[] = ['Follow-ups needing assignment', $followUps->filter(fn ($r) => $r->followUpFlag() === 'Assign owner/date/status')->count()];
        $rows[] = [];
        $rows[] = ['Scope', $scope];
        $rows[] = ['Generated', now(config('surveys.timezone'))->toImmutable()];
        $book->sheet('Dashboard', $rows, [0, $header]);

        foreach ($report->surveys as $survey) {
            $columns = self::columns($survey, $contacts);
            $rows = [$columns];
            foreach ($report->of($survey->slug) as $response) {
                $rows[] = self::row($survey, $response, $columns);
            }
            $book->sheet($survey->audience, $rows);
        }

        self::analysis($book, 'Service Demand', $report, 'families', [['services', true], ['timing', false], ['hours', false], ['schedule', false]], null, 'Multi-select shares may sum above 100%.');
        self::analysis($book, 'Pricing Analysis', $report, 'families', [['price_band', false], ['payment', false]], 'price_exact');
        self::analysis($book, 'Compensation Analysis', $report, 'caregivers', [['wage_band', false], ['benefits', false], ['work_type', false]], 'wage_exact');

        $rows = [];
        $headers = [];
        foreach (['county' => 'County', 'city' => 'City', 'zip' => 'ZIP code'] as $field => $label) {
            $headers[] = count($rows);
            $rows[] = [$label, ...$report->surveys->pluck('audience')->all(), 'Total'];
            foreach ($report->geography($field) as $g) {
                $rows[] = [$g['label'], ...array_values($g['counts']), $g['total']];
            }
            $rows[] = [];
        }
        $headers[] = count($rows);
        $rows[] = ['Caregivers willing to work', 'Responses'];
        foreach ($report->distribution('caregivers', 'work_counties')['rows'] as $r) {
            $rows[] = [$r['label'], $r['count']];
        }
        $book->sheet('Geographic Analysis', $rows, $headers);

        self::analysis($book, 'Investor Analysis', $report, 'investors', [['interest', false], ['investment_band', false], ['structure', false], ['investor_type', false], ['timeline', false], ['meeting', false]], null, 'No investment is committed by these responses.');

        if ($contacts) {
            $rows = [['Audience', 'Response ID', 'Consent check', 'Name', 'Email', 'Phone', 'Owner', 'Due date', 'Status', 'Next action / notes', 'Last contact', 'Action flag']];
            foreach ($followUps as $r) {
                $rows[] = [$r->survey->audience, $r->response_id, $r->isContactable() ? 'Eligible' : 'Not eligible', $r->name, $r->email, $r->phone, $r->follow_up_owner, $r->follow_up_due?->toDateString(), $r->follow_up_status, $r->follow_up_notes, $r->last_contacted_on?->toDateString(), $r->followUpFlag()];
            }
            $book->sheet('Follow-up Tracker', $rows);
        }

        $rows = [['Audience', 'Field ID', 'Question', 'Type', 'Required', 'Active', 'Options']];
        foreach ($report->surveys as $survey) {
            foreach ($survey->questions as $q) {
                $rows[] = [$survey->audience, $q['key'], $q['label'], Survey::TYPES[$q['type']], $q['required'] ? 'Yes' : 'No', $q['active'] ? 'Yes' : 'No', implode('; ', $q['options'])];
            }
        }
        $book->sheet('Field Mapping', $rows);

        return $book->save();
    }

    private static function analysis(XlsxWorkbook $book, string $name, SurveyReport $report, string $slug, array $keys, ?string $exact = null, ?string $note = null): void
    {
        $rows = [];
        $headers = [];
        foreach ($keys as [$key, $sorted]) {
            $d = $report->distribution($slug, $key, $sorted);
            $headers[] = count($rows);
            $rows[] = [$d['label'], 'Responses', 'Share'];
            foreach ($d['rows'] as $r) {
                $rows[] = [$r['label'], $r['count'], XlsxWorkbook::percent($r['share'])];
            }
            $rows[] = ['Blank', $d['blank']];
            $rows[] = [];
        }
        if ($exact) {
            $a = $report->average($slug, $exact);
            $headers[] = count($rows);
            $rows[] = ['Optional exact USD/hour', 'Value'];
            $rows[] = ['Numeric answers', $a['count']];
            $rows[] = ['Average (exact answers only)', $a['average'] ?? 'n.a.'];
            $rows[] = [];
        }
        if ($note) {
            $rows[] = [$note];
        }
        $book->sheet($name, $rows, $headers);
    }
}
