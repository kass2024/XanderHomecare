@php($max = max([1, ...array_column($d['rows'], 'count')]))
<div class="survey-chart">
    <h3>{{ $d['label'] }}</h3>
    <p class="admin-panel-sub">{{ $d['answered'] }} answered · {{ $d['blank'] }} blank</p>
    <ul>
        @foreach ($d['rows'] as $r)
            <li>
                <span>{{ $r['label'] }}</span>
                <progress max="{{ $max }}" value="{{ $r['count'] }}" aria-hidden="true"></progress>
                <strong>{{ $r['count'] }} <small>{{ App\Support\SurveyReport::percent($r['share']) }}</small></strong>
            </li>
        @endforeach
    </ul>
</div>
