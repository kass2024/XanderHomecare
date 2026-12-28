<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\SurveyCampaign;
use App\Models\SurveyResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SurveyController
{
    public function index(Request $request): View
    {
        $this->rememberCampaign($request);

        return view('survey.index', ['surveys' => Survey::query()->where('active', true)->orderBy('id')->get()]);
    }

    public function privacy(): View
    {
        return view('survey.privacy');
    }

    public function show(Request $request, Survey $survey): View
    {
        abort_unless($survey->active, 404);
        $this->rememberCampaign($request);

        $token = $request->old('form_token');
        if (! is_string($token) || ! $this->readToken($token, $survey)) {
            $token = Crypt::encryptString(json_encode(['s' => $survey->slug, 't' => time(), 'n' => Str::random(32)]));
        }

        return view('survey.form', ['survey' => $survey, 'sections' => $survey->sections(), 'token' => $token]);
    }

    public function store(Request $request, Survey $survey): RedirectResponse
    {
        abort_unless($survey->active, 404);

        $token = $this->readToken($request->input('form_token'), $survey);
        if (! $token) {
            return redirect()->route('survey.show', $survey)->withErrors(['form' => 'This form has expired. Please start again.']);
        }

        $existing = SurveyResponse::query()->where('submission_token', $token['n'])->first();
        if ($existing) {
            return $this->confirm($request, $survey, $existing);
        }

        if (filled($request->input('website'))) {
            return redirect()->route('survey');
        }
        if (time() - $token['t'] < config('surveys.minimum_seconds')) {
            return back()->withInput()->withErrors(['form' => 'Please take a moment to review your answers, then submit again.']);
        }

        $questions = $survey->activeQuestions();
        $rules = ['consent' => ['required', Rule::in(['Yes', 'No'])], 'answers' => ['nullable', 'array']];
        $attributes = ['consent' => 'contact permission'];
        foreach ($questions as $q) {
            $field = 'answers.'.$q['key'];
            $base = [$q['required'] ? 'required' : 'nullable'];
            $attributes[$field] = Str::limit($q['label'], 70);
            $rules[$field] = match ($q['type']) {
                'single' => [...$base, 'string', Rule::in($q['options'])],
                'multi' => [...$base, 'array', 'max:'.count($q['options'])],
                'number' => [...$base, 'numeric', 'min:0', 'max:10000000'],
                default => match ($q['key']) {
                    'zip' => [...$base, 'string', 'regex:/\A\d{5}\z/'],
                    'city' => [...$base, 'string', 'max:100'],
                    default => [...$base, 'string', 'max:500'],
                },
            };
            if ($q['type'] === 'multi') {
                $rules[$field.'.*'] = ['string', 'distinct', Rule::in($q['options'])];
            }
        }

        $consent = $request->input('consent') === 'Yes';
        if ($consent) {
            $rules['name'] = 'nullable|string|max:120';
            $rules['email'] = 'nullable|email:rfc|max:254';
            $rules['phone'] = ['nullable', 'string', 'regex:/\A(?=(?:\D*\d){7,})[+0-9 ().-]{7,32}\z/'];
        }

        $validator = Validator::make($request->all(), $rules, [
            'answers.zip.regex' => 'Enter a five-digit ZIP code.',
            'phone.regex' => 'Enter a valid phone number.',
            'consent.required' => 'Please choose Yes or No.',
            'answers.*.required' => 'Please answer this question.',
            'answers.*.numeric' => 'Enter a number only, without a dollar sign.',
            'answers.*.min' => 'Enter an amount of 0 or more.',
            'answers.*.in' => 'Please choose one of the listed options.',
        ], $attributes);

        $validator->after(function ($validator) use ($request, $questions): void {
            $answers = $request->input('answers', []);
            if (! is_array($answers)) {
                return;
            }
            foreach ($questions as $q) {
                $value = $answers[$q['key']] ?? null;
                if ($q['type'] === 'multi' && is_array($value) && count($value) > 1) {
                    $exclusive = array_intersect(array_filter($value, 'is_string'), config('surveys.exclusive_options'));
                    if ($exclusive) {
                        $validator->errors()->add('answers.'.$q['key'], '“'.reset($exclusive).'” cannot be combined with other choices.');
                    }
                }
                if ($q['type'] === 'text' && is_string($value) && preg_match('/\b\d{3}-\d{2}-\d{4}\b|\b(?:\d[ -]?){13,19}\b/', $value)) {
                    $validator->errors()->add('answers.'.$q['key'], 'Please remove any Social Security or account numbers.');
                }
            }
        });

        $data = $validator->validate();
        $answers = [];
        foreach ($questions as $q) {
            $value = $data['answers'][$q['key']] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $answers[$q['key']] = match ($q['type']) {
                'multi' => array_values(array_intersect($q['options'], $value)),
                'number' => round((float) $value, 2),
                default => trim($value),
            };
        }

        $shared = [];
        foreach (['county', 'city', 'zip', 'source'] as $key) {
            $shared[$key] = $answers[$key] ?? null;
            unset($answers[$key]);
        }
        if ($shared['city']) {
            $shared['city'] = preg_replace('/\s+/', ' ', $shared['city']);
        }

        $campaign = $request->session()->get('survey_campaign');
        try {
            $response = SurveyResponse::create([
                ...$shared,
                'response_id' => $survey->prefix.'-'.Str::upper(Str::random(10)),
                'submission_token' => $token['n'],
                'survey_id' => $survey->id,
                'survey_version' => $survey->version,
                'submitted_at' => now(),
                'answers' => $answers,
                'consent' => $consent,
                'consent_at' => now(),
                'name' => $consent ? ($data['name'] ?? null) : null,
                'email' => $consent && ! empty($data['email']) ? strtolower($data['email']) : null,
                'phone' => $consent ? ($data['phone'] ?? null) : null,
                'survey_campaign_id' => $campaign && SurveyCampaign::whereKey($campaign)->exists() ? $campaign : null,
                'channel' => $request->session()->get('survey_channel'),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            $response = SurveyResponse::query()->where('submission_token', $token['n'])->first() ?? throw $e;
        }

        return $this->confirm($request, $survey, $response);
    }

    public function thanks(Request $request, Survey $survey): View|RedirectResponse
    {
        $id = $request->session()->get('survey_done.'.$survey->slug);
        if (! $id) {
            return redirect()->route('survey');
        }

        return view('survey.thanks', ['survey' => $survey, 'responseId' => $id]);
    }

    private function confirm(Request $request, Survey $survey, SurveyResponse $response): RedirectResponse
    {
        $request->session()->put('survey_done.'.$survey->slug, $response->response_id);

        return redirect()->route('survey.thanks', $survey);
    }

    private function readToken(mixed $token, Survey $survey): ?array
    {
        if (! is_string($token) || strlen($token) > 1000) {
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return ($data['s'] ?? null) === $survey->slug && isset($data['t'], $data['n']) && time() - $data['t'] < 86400 ? $data : null;
    }

    private function rememberCampaign(Request $request): void
    {
        $slug = $request->query('campaign');
        if (is_string($slug) && $slug !== '') {
            $campaign = SurveyCampaign::query()->where('slug', $slug)->first();
            if ($campaign) {
                $request->session()->put('survey_campaign', $campaign->id);
            }
        }
        if ($request->query('via') === 'qr') {
            $request->session()->put('survey_channel', 'qr');
        }
    }
}
