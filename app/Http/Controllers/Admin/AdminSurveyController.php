<?php

namespace App\Http\Controllers\Admin;

use App\Models\Survey;
use App\Models\SurveyAudit;
use App\Models\SurveyCampaign;
use App\Models\SurveyResponse;
use App\Support\AdminExport;
use App\Support\PdfReport;
use App\Support\QrCode;
use App\Support\SurveyExport;
use App\Support\SurveyReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminSurveyController
{
    public function dashboard(Request $request): View
    {
        $filters = $this->filters($request);
        $report = $this->report($filters);

        return view('admin.surveys.dashboard', [
            'report' => $report,
            'filters' => $filters,
            'options' => $this->options(),
            'recent' => $report->responses->sortByDesc('submitted_at')->take(6),
        ]);
    }

    public function responses(Request $request): View
    {
        $filters = $this->filters($request);

        return view('admin.surveys.responses', [
            'responses' => SurveyResponse::query()->with(['survey', 'campaign'])->filtered($filters)->latest('submitted_at')->latest('id')->paginate(25)->withQueryString(),
            'filters' => $filters,
            'options' => $this->options(),
        ]);
    }

    public function show(SurveyResponse $response): View
    {
        $response->load(['survey', 'campaign']);
        SurveyAudit::record('Viewed response', $response->response_id);

        return view('admin.surveys.response', ['response' => $response]);
    }

    public function update(Request $request, SurveyResponse $response): RedirectResponse
    {
        $data = $request->validate([
            'follow_up_owner' => 'nullable|string|max:80',
            'follow_up_due' => 'nullable|date',
            'follow_up_status' => ['nullable', Rule::in(config('surveys.follow_up_statuses'))],
            'follow_up_notes' => 'nullable|string|max:2000',
            'last_contacted_on' => 'nullable|date',
            'excluded' => 'sometimes|boolean',
        ]);
        if (! $response->isContactable() && in_array($data['follow_up_status'] ?? null, ['Contacted', 'In progress'], true)) {
            return back()->withInput()->withErrors(['follow_up_status' => 'This respondent has not given contact permission with a usable email or phone.']);
        }
        $response->update([...$data, 'excluded' => $request->boolean('excluded')]);
        SurveyAudit::record('Updated response', $response->response_id);

        return back()->with('status', 'Response updated.');
    }

    public function contact(Request $request, SurveyResponse $response): RedirectResponse
    {
        abort_unless($response->consent, 422);
        $data = $request->validate([
            'name' => 'nullable|string|max:120',
            'email' => 'nullable|email:rfc|max:254',
            'phone' => ['nullable', 'string', 'regex:/\A(?=(?:\D*\d){7,})[+0-9 ().-]{7,32}\z/'],
            'city' => 'nullable|string|max:100',
            'zip' => ['nullable', 'regex:/\A\d{5}\z/'],
        ]);
        $data['email'] = isset($data['email']) ? strtolower($data['email']) : null;
        $response->update($data);
        SurveyAudit::record('Corrected contact details', $response->response_id);

        return back()->with('status', 'Contact details corrected.');
    }

    public function withdraw(SurveyResponse $response): RedirectResponse
    {
        $response->update([
            'consent' => false,
            'consent_withdrawn_at' => now(),
            'name' => null, 'email' => null, 'phone' => null,
            'follow_up_status' => 'Withdrawn',
            'follow_up_notes' => null,
        ]);
        SurveyAudit::record('Withdrew consent', $response->response_id);

        return back()->with('status', 'Consent withdrawn and contact details removed.');
    }

    public function destroy(SurveyResponse $response): RedirectResponse
    {
        SurveyAudit::record('Deleted response', $response->response_id);
        $response->delete();

        return redirect()->route('admin.surveys.responses')->with('status', 'Response deleted.');
    }

    public function followUps(Request $request): View
    {
        $filters = $this->filters($request);
        $report = $this->report($filters);

        return view('admin.surveys.follow-ups', ['rows' => $report->followUps()->sortByDesc('submitted_at'), 'filters' => $filters, 'options' => $this->options()]);
    }

    public function export(Request $request, string $format): Response
    {
        $filters = $this->filters($request);
        $contacts = $request->boolean('contacts');
        $report = $this->report($filters);
        $scope = $filters ? http_build_query($filters, '', ', ') : 'All responses';

        if ($request->boolean('followups')) {
            $rows = $report->followUps()->sortByDesc('submitted_at')->map(fn (SurveyResponse $r): array => [
                $r->survey->audience,
                $r->response_id,
                $r->name,
                $r->email,
                $r->phone,
                $r->county,
                $r->follow_up_owner,
                $r->follow_up_due?->toDateString(),
                $r->follow_up_status,
                $r->follow_up_notes,
                $r->last_contacted_on?->toDateString(),
                $r->followUpFlag(),
            ])->values();
            SurveyAudit::record('Exported '.strtoupper($format), $rows->count().' follow-ups; '.$scope);

            return AdminExport::download(
                $format,
                'xander-care-survey-follow-ups',
                'Survey Follow-up Tracker',
                $scope,
                ['Audience', 'Response ID', 'Name', 'Email', 'Phone', 'County', 'Owner', 'Due date', 'Status', 'Next action / notes', 'Last contact', 'Action flag'],
                $rows,
                [1.1, 1.1, 1.2, 1.4, 0.9, 0.9, 1.0, 0.9, 1.0, 1.8, 0.9, 1.1],
                'Follow-ups',
                'L',
                [
                    'Follow-ups' => $rows->count(),
                    'Scope' => $scope,
                    'Generated' => now(config('surveys.timezone'))->format('M j, Y g:i A').' PT',
                ]
            );
        }

        SurveyAudit::record('Exported '.strtoupper($format), $report->responses->count().' responses; '.($contacts ? 'with contacts' : 'without contacts').'; '.$scope);

        if ($format === 'xlsx') {
            return response()->download(SurveyExport::workbook($report, $contacts, $scope), 'Xander Care - Pre-Launch Market Research.xlsx')->deleteFileAfterSend();
        }

        $surveys = $report->surveys->when(! empty($filters['category']), fn ($c) => $c->where('slug', $filters['category']));

        if ($format === 'pdf') {
            $pdf = new PdfReport('Pre-Launch Market Research', $scope, 'L');
            $totals = $report->totals();
            $price = $report->average('families', 'price_exact');
            $wage = $report->average('caregivers', 'wage_exact');
            $pdf->keyValues([
                'Total responses' => $report->responses->count(),
                'Audience totals' => collect($totals)->map(fn ($t) => $t['survey']->audience.': '.$t['count'])->implode(' · '),
                'Average family rate / hour' => $price['average'] === null ? 'n.a.' : '$'.number_format($price['average'], 2).' ('.$price['count'].' answers)',
                'Average caregiver pay / hour' => $wage['average'] === null ? 'n.a.' : '$'.number_format($wage['average'], 2).' ('.$wage['count'].' answers)',
                'Interested investors' => $report->interestedInvestors(),
                'Scope' => $scope,
            ]);
            $pdf->paragraph('Key response fields are shown below. Download the Excel workbook or CSV file for every answer.');
            foreach ($surveys as $survey) {
                $available = SurveyExport::columns($survey, $contacts);
                $columns = array_values(array_intersect(['response_id', 'submitted_at', 'county', 'city', 'zip', 'interest', 'consent', 'name', 'email', 'phone'], $available));
                $rows = $report->of($survey->slug)->map(fn (SurveyResponse $response): array => SurveyExport::row($survey, $response, $columns));
                $pdf->heading($survey->audience.' ('.$rows->count().' responses)');
                $pdf->table($columns, $rows, array_fill(0, count($columns), 1.0));
            }

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="xander-care-survey-'.($filters['category'] ?? 'all').'-'.now(config('surveys.timezone'))->format('Y-m-d').'.pdf"',
            ]);
        }

        $name = 'xander-care-survey-'.($filters['category'] ?? 'all').'-'.now(config('surveys.timezone'))->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($surveys, $report, $contacts): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $columns = [];
            foreach ($surveys as $survey) {
                $columns = array_values(array_unique([...$columns, ...SurveyExport::columns($survey, $contacts)]));
            }
            $combined = $surveys->count() > 1;
            fputcsv($out, $combined ? ['audience', ...$columns] : $columns, escape: '');
            foreach ($surveys as $survey) {
                $own = array_flip(SurveyExport::columns($survey, $contacts));
                foreach ($report->of($survey->slug) as $response) {
                    $row = SurveyExport::row($survey, $response, $columns);
                    $row = array_map(fn ($v, $c) => isset($own[$c]) ? SurveyExport::csvSafe($v) : '', $row, $columns);
                    fputcsv($out, $combined ? [$survey->audience, ...$row] : $row, escape: '');
                }
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function questions(Request $request): View
    {
        $surveys = Survey::query()->orderBy('id')->get();
        $survey = $surveys->firstWhere('slug', $request->query('survey')) ?? $surveys->first();

        return view('admin.surveys.questions', ['surveys' => $surveys, 'survey' => $survey]);
    }

    public function settings(Request $request, Survey $survey): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:80',
            'summary' => 'required|string|max:240',
            'cta' => 'required|string|max:60',
            'duration' => 'required|string|max:40',
            'notice' => 'required|string|max:300',
            'confirmation' => 'required|string|max:500',
            'target' => 'required|integer|min:0|max:1000000',
            'active' => 'sometimes|boolean',
        ]);
        $survey->update([...$data, 'active' => $request->boolean('active')]);
        SurveyAudit::record('Updated survey settings', $survey->audience);

        return redirect()->route('admin.surveys.questions', ['survey' => $survey->slug])->with('status', 'Survey settings saved.');
    }

    public function question(Survey $survey, ?string $key = null): View
    {
        $question = $key ? $survey->question($key) : ['key' => '', 'label' => '', 'type' => 'single', 'options' => [], 'section' => '', 'required' => false, 'help' => '', 'active' => true];
        abort_unless($question, 404);

        return view('admin.surveys.question', ['survey' => $survey, 'question' => $question, 'sections' => array_unique(array_column($survey->questions, 'section'))]);
    }

    public function saveQuestion(Request $request, Survey $survey, ?string $key = null): RedirectResponse
    {
        $existing = $key ? $survey->question($key) : null;
        abort_if($key && ! $existing, 404);
        $locked = $key && in_array($key, Survey::LOCKED, true);

        $data = $request->validate([
            'label' => 'required|string|max:200',
            'type' => ['required', Rule::in(array_keys(Survey::TYPES))],
            'options' => 'nullable|string|max:5000',
            'section' => 'required|string|max:40',
            'help' => 'nullable|string|max:200',
            'required' => 'sometimes|boolean',
            'active' => 'sometimes|boolean',
        ]);
        $type = $existing ? $existing['type'] : $data['type'];
        $options = [];
        if (in_array($type, ['single', 'multi'], true)) {
            $options = array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/', $data['options'] ?? '')), fn ($o) => $o !== '')));
            if (count($options) < 2 || count($options) > 30) {
                return back()->withInput()->withErrors(['options' => 'Enter between 2 and 30 choices, one per line.']);
            }
            foreach ($options as $option) {
                if (mb_strlen($option) > 120 || str_contains($option, '|')) {
                    return back()->withInput()->withErrors(['options' => 'Each choice must be 120 characters or fewer and cannot contain “|”.']);
                }
            }
        }

        $questions = $survey->questions;
        if (! $existing) {
            $base = Str::limit(Str::slug($data['label'], '_'), 40, '') ?: 'question';
            $taken = [...array_column($questions, 'key'), ...Survey::RESERVED];
            $key = $base;
            for ($i = 2; in_array($key, $taken, true); $i++) {
                $key = $base.'_'.$i;
            }
        }

        $question = [
            'key' => $key,
            'label' => $data['label'],
            'type' => $type,
            'options' => $options,
            'section' => $data['section'],
            'required' => in_array($key, ['county', 'interest'], true) || $request->boolean('required'),
            'help' => $data['help'] ?? '',
            'active' => $locked || $request->boolean('active'),
        ];

        if ($existing) {
            $questions = array_map(fn ($q) => $q['key'] === $key ? $question : $q, $questions);
        } else {
            $questions[] = $question;
        }
        $survey->saveQuestions($questions);
        SurveyAudit::record($existing ? 'Edited question' : 'Added question', $survey->audience.': '.$key);

        return redirect()->route('admin.surveys.questions', ['survey' => $survey->slug])->with('status', 'Question saved. The survey is now version '.$survey->versionLabel().'.');
    }

    public function moveQuestion(Request $request, Survey $survey, string $key): RedirectResponse
    {
        $direction = $request->validate(['direction' => 'required|in:up,down'])['direction'];
        $questions = $survey->questions;
        $index = array_search($key, array_column($questions, 'key'), true);
        abort_if($index === false, 404);
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if (isset($questions[$swap])) {
            [$questions[$index], $questions[$swap]] = [$questions[$swap], $questions[$index]];
            $survey->saveQuestions($questions);
            SurveyAudit::record('Reordered question', $survey->audience.': '.$key);
        }

        return redirect()->to(route('admin.surveys.questions', ['survey' => $survey->slug]).'#q-'.$key);
    }

    public function links(): View
    {
        $surveys = Survey::query()->orderBy('id')->get();
        $campaigns = SurveyCampaign::query()->with('survey')->withCount('responses')->latest('id')->get();

        return view('admin.surveys.links', [
            'surveys' => $surveys,
            'links' => $this->linkList($surveys, $campaigns),
        ]);
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:80', 'survey_id' => 'nullable|integer|exists:surveys,id']);
        $base = Str::limit(Str::slug($data['name']), 50, '') ?: 'campaign';
        $slug = $base;
        for ($i = 2; SurveyCampaign::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        SurveyCampaign::create([...$data, 'slug' => $slug]);
        SurveyAudit::record('Created campaign link', $slug);

        return back()->with('status', 'Campaign link created.');
    }

    public function destroyCampaign(SurveyCampaign $campaign): RedirectResponse
    {
        SurveyAudit::record('Deleted campaign link', $campaign->slug);
        $campaign->delete();

        return back()->with('status', 'Campaign link removed.');
    }

    public function qr(string $link, string $format): Response
    {
        $item = $this->linkList(Survey::query()->orderBy('id')->get(), SurveyCampaign::query()->with('survey')->get())[$link] ?? abort(404);

        return response(QrCode::$format($item['qr']), 200, [
            'Content-Type' => $format === 'svg' ? 'image/svg+xml' : 'image/png',
            'Content-Disposition' => 'attachment; filename="xander-care-'.$link.'-qr.'.$format.'"',
        ]);
    }

    public function audit(): View
    {
        return view('admin.surveys.audit', ['audits' => SurveyAudit::query()->with('user')->latest('id')->paginate(40)]);
    }

    public function exportAudit(string $format): Response
    {
        $rows = SurveyAudit::query()->with('user')->latest('id')->get()->map(fn (SurveyAudit $audit): array => [
            $audit->created_at->copy()->setTimezone(config('surveys.timezone'))->format('M j, Y g:i A'),
            $audit->user?->email,
            $audit->action,
            $audit->detail,
        ]);

        return AdminExport::download(
            $format,
            'xander-care-survey-audit-log',
            'Survey Audit Log',
            'All recorded survey activity',
            ['When (PT)', 'Administrator', 'Action', 'Details'],
            $rows,
            [1.1, 1.4, 1.2, 2.6],
            'Audit log',
            'L',
            [
                'Entries' => $rows->count(),
                'Generated' => now(config('surveys.timezone'))->format('M j, Y g:i A').' PT',
            ]
        );
    }

    public function guide(): View
    {
        return view('admin.surveys.guide', ['surveys' => Survey::query()->orderBy('id')->get()]);
    }

    private function linkList($surveys, $campaigns): array
    {
        $make = fn (string $label, ?Survey $survey, ?SurveyCampaign $campaign = null) => [
            'label' => $label,
            'campaign' => $campaign,
            'url' => $this->url($survey, $campaign ? ['campaign' => $campaign->slug] : []),
            'qr' => $this->url($survey, ($campaign ? ['campaign' => $campaign->slug] : []) + ['via' => 'qr']),
        ];
        $links = ['community-survey' => $make('Community Survey page', null)];
        foreach ($surveys as $survey) {
            $links[$survey->slug] = $make($survey->title, $survey);
        }
        foreach ($campaigns as $campaign) {
            $links['campaign-'.$campaign->slug] = $make($campaign->name, $campaign->survey, $campaign);
        }

        return $links;
    }

    private function url(?Survey $survey, array $query): string
    {
        return $survey ? route('survey.show', [$survey, ...$query]) : route('survey', $query);
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(Survey::query()->pluck('slug')->all())],
            'county' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:100',
            'zip' => ['nullable', 'regex:/\A\d{5}\z/'],
            'campaign' => 'nullable|integer',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
            'include_excluded' => 'nullable|boolean',
        ]);

        return array_filter($filters, fn ($v) => $v !== null && $v !== '' && $v !== '0');
    }

    private function report(array $filters): SurveyReport
    {
        return new SurveyReport(
            Survey::query()->orderBy('id')->get(),
            SurveyResponse::query()->with('survey')->filtered($filters)->orderBy('submitted_at')->orderBy('id')->get(),
        );
    }

    private function options(): array
    {
        $surveys = Survey::query()->orderBy('id')->get();
        $counties = $surveys->flatMap(fn ($s) => $s->question('county')['options'] ?? [])
            ->merge(SurveyResponse::query()->whereNotNull('county')->distinct()->pluck('county'))->unique()->values();

        return [
            'surveys' => $surveys,
            'counties' => $counties,
            'cities' => SurveyResponse::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->unique(fn ($c) => mb_strtolower($c))->values(),
            'campaigns' => SurveyCampaign::query()->orderBy('name')->get(),
        ];
    }
}
