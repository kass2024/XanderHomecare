@extends('layouts.admin')
@section('title', 'Community Survey')

@section('body')
@php
    $totals = $report->totals();
    $price = $report->average('families', 'price_exact');
    $wage = $report->average('caregivers', 'wage_exact');
    $followUps = $report->followUps();
    $show = fn ($slug) => empty($filters['category']) || $filters['category'] === $slug;
    $pct = fn ($v) => App\Support\SurveyReport::percent($v);
@endphp
<header class="admin-title">
    <div><h1>Pre-Launch Research Dashboard</h1><p>Community survey results across San Francisco, Marin, Alameda, and Contra Costa counties.</p></div>
    <a class="button button-outline" href="{{ route('survey') }}" target="_blank" rel="noopener">Open survey page</a>
</header>
@include('admin.surveys.nav')
@include('admin.surveys.filters', ['action' => route('admin.surveys.dashboard')])

<section class="admin-kpi-grid" aria-label="Survey totals">
    <div class="admin-kpi-card is-accent">
        <div class="admin-kpi-top"><span class="admin-kpi-label">Total responses</span><span class="admin-kpi-icon"><x-icon name="clipboard-list" /></span></div>
        <strong class="admin-kpi-value">{{ $report->responses->count() }}</strong>
        <span class="admin-kpi-meta">{{ $pct($report->surveys->sum('target') ? $report->responses->count() / $report->surveys->sum('target') : null) }} of {{ $report->surveys->sum('target') }} target</span>
    </div>
    @foreach ($totals as $t)
        <a class="admin-kpi-card" href="{{ route('admin.surveys.responses', [...$filters, 'category' => $t['survey']->slug]) }}">
            <div class="admin-kpi-top"><span class="admin-kpi-label">{{ $t['survey']->audience }}</span><span class="admin-kpi-icon"><x-icon :name="$t['survey']->icon" /></span></div>
            <strong class="admin-kpi-value">{{ $t['count'] }}</strong>
            <span class="admin-kpi-meta">{{ $t['contactable'] }} contactable · target {{ $t['survey']->target }}</span>
        </a>
    @endforeach
</section>

<div class="admin-monitor-grid survey-admin-block">
    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Collection targets</h2><a class="text-link" href="{{ route('admin.surveys.questions') }}">Edit targets</a></div>
        <div class="survey-chart"><ul>
            @foreach ($totals as $t)
                <li><span>{{ $t['survey']->audience }}</span>
                    <progress max="{{ max(1, $t['survey']->target) }}" value="{{ min($t['count'], max(1, $t['survey']->target)) }}" aria-label="{{ $t['survey']->audience }} progress"></progress>
                    <strong>{{ $t['count'] }}/{{ $t['survey']->target }} <small>{{ $pct($t['progress']) }}</small></strong></li>
            @endforeach
        </ul></div>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Key indicators</h2></div>
        <dl class="admin-details">
            <dt>Average family rate / hour</dt><dd>{{ $price['average'] === null ? 'n.a.' : '$'.number_format($price['average'], 2) }} ({{ $price['count'] }} answers)</dd>
            <dt>Average caregiver pay / hour</dt><dd>{{ $wage['average'] === null ? 'n.a.' : '$'.number_format($wage['average'], 2) }} ({{ $wage['count'] }} answers)</dd>
            <dt>Interested investors</dt><dd>{{ $report->interestedInvestors() }} very or somewhat interested</dd>
            <dt>Follow-ups overdue</dt><dd><a class="text-link" href="{{ route('admin.surveys.follow-ups', $filters) }}">{{ $followUps->filter(fn ($r) => $r->followUpFlag() === 'Overdue')->count() }}</a></dd>
            <dt>Follow-ups to assign</dt><dd><a class="text-link" href="{{ route('admin.surveys.follow-ups', $filters) }}">{{ $followUps->filter(fn ($r) => $r->followUpFlag() === 'Assign owner/date/status')->count() }}</a></dd>
        </dl>
    </section>
</div>

<div class="admin-monitor-grid survey-admin-block">
    @if ($show('families'))
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Service demand</h2><p class="admin-panel-sub">Share of all family responses. Totals can exceed 100%.</p></div></div>
            @include('admin.surveys.bars', ['d' => $report->distribution('families', 'services', true)])
            @include('admin.surveys.bars', ['d' => $report->distribution('families', 'timing')])
        </section>
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Pricing expectations</h2><p class="admin-panel-sub">Share of answered responses.</p></div></div>
            @include('admin.surveys.bars', ['d' => $report->distribution('families', 'price_band')])
            @include('admin.surveys.bars', ['d' => $report->distribution('families', 'payment')])
        </section>
    @endif
    @if ($show('caregivers'))
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Caregiver compensation</h2><p class="admin-panel-sub">Expected gross hourly pay and benefits.</p></div></div>
            @include('admin.surveys.bars', ['d' => $report->distribution('caregivers', 'wage_band')])
            @include('admin.surveys.bars', ['d' => $report->distribution('caregivers', 'benefits', true)])
        </section>
    @endif
    @if ($show('investors'))
        <section class="admin-panel">
            <div class="admin-panel-head"><div><h2>Investor interest</h2><p class="admin-panel-sub">Nonbinding expressions of interest. No investment is committed.</p></div></div>
            @include('admin.surveys.bars', ['d' => $report->distribution('investors', 'interest')])
            @include('admin.surveys.bars', ['d' => $report->distribution('investors', 'investment_band')])
        </section>
    @endif
</div>

<section class="admin-panel survey-admin-block">
    <div class="admin-panel-head"><div><h2>Geographic demand</h2><p class="admin-panel-sub">Select a place to filter the dashboard.</p></div></div>
    <div class="survey-geo">
        @foreach (['county' => 'County', 'city' => 'City', 'zip' => 'ZIP code'] as $field => $label)
            @php($rows = $report->geography($field))
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">{{ $label }}</th>@foreach ($report->surveys as $s)<th scope="col">{{ $s->audience }}</th>@endforeach<th scope="col">Total</th></tr></thead>
                    <tbody>
                        @forelse (array_slice($rows, 0, 15) as $g)
                            <tr><td><a class="text-link" href="{{ route('admin.surveys.dashboard', [...$filters, $field => $g['label']]) }}">{{ $g['label'] }}</a></td>
                                @foreach ($g['counts'] as $n)<td>{{ $n }}</td>@endforeach<td><strong>{{ $g['total'] }}</strong></td></tr>
                        @empty
                            <tr><td colspan="{{ $report->surveys->count() + 2 }}">No data yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if (count($rows) > 15)<p class="admin-panel-sub">Showing the top 15 of {{ count($rows) }}. The Excel export includes all.</p>@endif
            </div>
        @endforeach
    </div>
</section>

<section class="admin-panel survey-admin-block">
    <div class="admin-panel-head"><div><h2>All survey results</h2><p class="admin-panel-sub">Every choice question, including questions you add.</p></div></div>
    @foreach ($report->surveys as $s)
        @continue(! $show($s->slug))
        <details class="survey-results">
            <summary>{{ $s->title }} ({{ $report->of($s->slug)->count() }})</summary>
            <div class="admin-monitor-grid">
                @foreach ($s->questions as $q)
                    @if (in_array($q['type'], ['single', 'multi'], true))
                        @include('admin.surveys.bars', ['d' => $report->distribution($s->slug, $q['key'])])
                    @elseif ($q['type'] === 'number')
                        @php($a = $report->average($s->slug, $q['key']))
                        <div class="survey-chart"><h3>{{ $q['label'] }}</h3><p>Average: {{ $a['average'] === null ? 'n.a.' : '$'.number_format($a['average'], 2) }} from {{ $a['count'] }} answers</p></div>
                    @endif
                @endforeach
            </div>
        </details>
    @endforeach
</section>

<section class="admin-panel">
    <div class="admin-panel-head"><h2>Latest responses</h2><a class="text-link" href="{{ route('admin.surveys.responses', $filters) }}">View all</a></div>
    @include('admin.surveys.table', ['rows' => $recent])
</section>
@endsection
