@extends('layouts.admin')
@section('title', 'Survey Response')

@section('body')
<header class="admin-title">
    <div><a class="text-link" href="{{ route('admin.surveys.responses') }}">Back to responses</a><h1>{{ $response->response_id }}</h1>
        <p>{{ $response->survey->title }} · {{ $response->localTime()->format('M j, Y g:i A') }} PT · Version 1.{{ $response->survey_version - 1 }}</p></div>
    @if ($response->excluded)<span class="inquiry-status status-failed">Excluded from reports</span>@endif
</header>

<div class="admin-overview-grid">
    <div class="admin-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><h2>Answers</h2></div>
            @if ($response->survey->slug === 'investors')<p class="admin-section-help">Nonbinding expression of interest. This is not an investment commitment.</p>@endif
            <dl class="survey-answers">
                @foreach ($response->survey->questions as $q)
                    @php($v = $response->answer($q['key']))
                    <div><dt>{{ $q['label'] }}</dt><dd>{{ $v === null ? '—' : (is_array($v) ? implode(', ', $v) : ($q['type'] === 'number' ? '$'.number_format((float) $v, 2) : $v)) }}</dd></div>
                @endforeach
                <div><dt>Campaign</dt><dd>{{ $response->campaign?->name ?? '—' }}@if($response->channel === 'qr') · via QR code @endif</dd></div>
            </dl>
        </section>
    </div>
    <div class="admin-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><h2>Consent and contact</h2></div>
            <dl class="admin-details">
                <dt>Permission</dt><dd>{{ $response->consent ? 'Yes' : 'No' }}</dd>
                <dt>Recorded</dt><dd>{{ $response->consent_at->copy()->setTimezone(config('surveys.timezone'))->format('M j, Y g:i A') }} PT</dd>
                @if ($response->consent_withdrawn_at)<dt>Withdrawn</dt><dd>{{ $response->consent_withdrawn_at->copy()->setTimezone(config('surveys.timezone'))->format('M j, Y') }}</dd>@endif
                <dt>Outreach</dt><dd>{{ $response->isContactable() ? 'Eligible' : 'Not eligible' }}</dd>
                @if ($response->consent)
                    <dt>Name</dt><dd>{{ $response->name ?: '—' }}</dd>
                    <dt>Email</dt><dd>@if($response->email)<a class="text-link" href="mailto:{{ $response->email }}">{{ $response->email }}</a>@else — @endif</dd>
                    <dt>Phone</dt><dd>{{ $response->phone ?: '—' }}</dd>
                @endif
            </dl>
            @if ($response->consent)
                <details class="survey-disclosure">
                    <summary>Correct details</summary>
                    <form class="admin-fields" method="post" action="{{ route('admin.surveys.contact', $response) }}">
                        @csrf @method('PATCH')
                        @foreach (['name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'city' => 'City', 'zip' => 'ZIP code'] as $f => $l)
                            <x-form-field :name="$f" :label="$l"><input id="{{ $f }}" name="{{ $f }}" value="{{ old($f, $response->$f) }}"></x-form-field>
                        @endforeach
                        <button class="button button-outline" type="submit">Save corrections</button>
                    </form>
                </details>
                <details class="survey-disclosure">
                    <summary>Withdraw consent</summary>
                    <form method="post" action="{{ route('admin.surveys.withdraw', $response) }}">
                        @csrf
                        <p>This removes the name, email, phone, and follow-up notes. The research answers are kept anonymously.</p>
                        <button class="button button-outline" type="submit">Withdraw consent</button>
                    </form>
                </details>
            @endif
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head"><h2>Follow-up</h2><span class="admin-pill-neutral">{{ $response->followUpFlag() }}</span></div>
            <form class="admin-fields" method="post" action="{{ route('admin.surveys.update', $response) }}">
                @csrf @method('PATCH')
                <x-form-field name="follow_up_owner" label="Owner"><input id="follow_up_owner" name="follow_up_owner" maxlength="80" value="{{ old('follow_up_owner', $response->follow_up_owner) }}"></x-form-field>
                <x-form-field name="follow_up_due" label="Due date"><input id="follow_up_due" type="date" name="follow_up_due" value="{{ old('follow_up_due', $response->follow_up_due?->toDateString()) }}"></x-form-field>
                <x-form-field name="follow_up_status" label="Status">
                    <select id="follow_up_status" name="follow_up_status"><option value="">Not set</option>
                        @foreach (config('surveys.follow_up_statuses') as $s)<option @selected(old('follow_up_status', $response->follow_up_status) === $s)>{{ $s }}</option>@endforeach
                    </select>
                </x-form-field>
                <x-form-field name="last_contacted_on" label="Last contact"><input id="last_contacted_on" type="date" name="last_contacted_on" value="{{ old('last_contacted_on', $response->last_contacted_on?->toDateString()) }}"></x-form-field>
                <x-form-field name="follow_up_notes" label="Next action / notes"><textarea id="follow_up_notes" name="follow_up_notes" rows="3" maxlength="2000">{{ old('follow_up_notes', $response->follow_up_notes) }}</textarea></x-form-field>
                <label class="checkbox-label"><input type="checkbox" name="excluded" value="1" @checked(old('excluded', $response->excluded))><span>Exclude from reports (test or duplicate)</span></label>
                <button class="button button-primary" type="submit">Save</button>
            </form>
        </section>

        <details class="admin-panel home-remove">
            <summary>Delete response</summary>
            <form method="post" action="{{ route('admin.surveys.destroy', $response) }}">
                @csrf @method('DELETE')
                <p>This permanently deletes {{ $response->response_id }}.</p>
                <button class="button button-outline" type="submit">Delete response</button>
            </form>
        </details>
    </div>
</div>
@endsection
