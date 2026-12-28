@extends('layouts.admin')
@section('title', 'Survey Questions')

@section('body')
<header class="admin-title">
    <div><h1>Survey questions</h1><p>Edit wording, choices, and order. Each change creates a new survey version.</p></div>
    <a class="button button-primary" href="{{ route('admin.surveys.question.new', $survey) }}">Add question</a>
</header>
@include('admin.surveys.nav')
<nav class="admin-status-tabs" aria-label="Choose survey">
    @foreach ($surveys as $s)
        <a href="{{ route('admin.surveys.questions', ['survey' => $s->slug]) }}" @if($s->is($survey)) aria-current="page" @endif>{{ $s->audience }} <span>{{ count($s->activeQuestions()) }}</span></a>
    @endforeach
</nav>

<div class="admin-overview-grid">
    <section class="admin-panel">
        <div class="admin-panel-head"><div><h2>{{ $survey->title }}</h2><p class="admin-panel-sub">Version {{ $survey->versionLabel() }}</p></div>
            @if ($survey->active)<a class="text-link" href="{{ route('survey.show', $survey) }}" target="_blank" rel="noopener">Preview</a>@endif</div>
        <ol class="survey-editor-list">
            @foreach ($survey->questions as $q)
                <li id="q-{{ $q['key'] }}" @class(['is-hidden' => ! $q['active']])>
                    <div>
                        <a class="text-link" href="{{ route('admin.surveys.question.edit', [$survey, $q['key']]) }}">{{ $q['label'] }}</a>
                        <small>{{ $q['section'] }} · {{ App\Models\Survey::TYPES[$q['type']] }} · {{ $q['required'] ? 'Required' : 'Optional' }} · <code>{{ $q['key'] }}</code>@unless($q['active']) · Hidden @endunless</small>
                    </div>
                    <div class="survey-move">
                        @foreach (['up' => 'chevron-up', 'down' => 'chevron-down'] as $dir => $icon)
                            <form method="post" action="{{ route('admin.surveys.question.move', [$survey, $q['key']]) }}">
                                @csrf<input type="hidden" name="direction" value="{{ $dir }}">
                                <button type="submit" aria-label="Move {{ $dir }}: {{ $q['label'] }}" @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))><x-icon :name="$icon" /></button>
                            </form>
                        @endforeach
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="admin-panel-sub">Contact permission and optional contact details are always shown at the end of the survey.</p>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Survey settings</h2></div>
        <form class="admin-fields" method="post" action="{{ route('admin.surveys.settings', $survey) }}">
            @csrf @method('PATCH')
            <x-form-field name="title" label="Title" :required="true"><input id="title" name="title" maxlength="80" required value="{{ old('title', $survey->title) }}"></x-form-field>
            <x-form-field name="summary" label="Summary" :required="true"><textarea id="summary" name="summary" rows="2" maxlength="240" required>{{ old('summary', $survey->summary) }}</textarea></x-form-field>
            <x-form-field name="cta" label="Button label" :required="true"><input id="cta" name="cta" maxlength="60" required value="{{ old('cta', $survey->cta) }}"></x-form-field>
            <x-form-field name="duration" label="Estimated time" :required="true"><input id="duration" name="duration" maxlength="40" required value="{{ old('duration', $survey->duration) }}"></x-form-field>
            <x-form-field name="notice" label="Notice before the survey" :required="true"><textarea id="notice" name="notice" rows="2" maxlength="300" required>{{ old('notice', $survey->notice) }}</textarea></x-form-field>
            <x-form-field name="confirmation" label="Confirmation message" :required="true"><textarea id="confirmation" name="confirmation" rows="3" maxlength="500" required>{{ old('confirmation', $survey->confirmation) }}</textarea></x-form-field>
            <x-form-field name="target" label="Response target" :required="true"><input id="target" type="number" name="target" min="0" required value="{{ old('target', $survey->target) }}"></x-form-field>
            <label class="checkbox-label"><input type="checkbox" name="active" value="1" @checked(old('active', $survey->active))><span>Accepting responses</span></label>
            <button class="button button-primary" type="submit">Save settings</button>
        </form>
    </section>
</div>
@endsection
