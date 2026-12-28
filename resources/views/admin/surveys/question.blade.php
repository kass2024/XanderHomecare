@extends('layouts.admin')
@section('title', $question['key'] ? 'Edit Question' : 'Add Question')

@section('body')
@php
    $editing = $question['key'] !== '';
    $locked = in_array($question['key'], App\Models\Survey::LOCKED, true);
    $mustRequire = in_array($question['key'], ['county', 'interest'], true);
@endphp
<header class="admin-title">
    <div><a class="text-link" href="{{ route('admin.surveys.questions', ['survey' => $survey->slug]) }}">Back to questions</a>
        <h1>{{ $editing ? 'Edit question' : 'Add question' }}</h1><p>{{ $survey->title }}@if($editing) · Field ID <code>{{ $question['key'] }}</code>@endif</p></div>
</header>
<section class="admin-panel survey-editor">
    <form class="admin-fields" method="post" action="{{ $editing ? route('admin.surveys.question.update', [$survey, $question['key']]) : route('admin.surveys.question.store', $survey) }}">
        @csrf
        @if ($editing) @method('PATCH') @endif
        <x-form-field name="label" label="Question" :required="true"><input id="label" name="label" maxlength="200" required value="{{ old('label', $question['label']) }}"></x-form-field>
        <x-form-field name="help" label="Help text"><input id="help" name="help" maxlength="200" value="{{ old('help', $question['help']) }}"></x-form-field>
        <div class="admin-field-grid">
            <x-form-field name="type" label="Answer type" :required="true">
                @if ($editing)
                    <input type="hidden" name="type" value="{{ $question['type'] }}">
                    <input id="type" value="{{ App\Models\Survey::TYPES[$question['type']] }}" readonly>
                    <small>The type stays fixed so earlier answers remain comparable.</small>
                @else
                    <select id="type" name="type" data-question-type>
                        @foreach (App\Models\Survey::TYPES as $v => $l)<option value="{{ $v }}" @selected(old('type', $question['type']) === $v)>{{ $l }}</option>@endforeach
                    </select>
                @endif
            </x-form-field>
            <x-form-field name="section" label="Survey step" :required="true">
                <input id="section" name="section" list="survey-sections" maxlength="40" required value="{{ old('section', $question['section']) }}">
                <datalist id="survey-sections">@foreach ($sections as $s)<option value="{{ $s }}">@endforeach</datalist>
                <small>Choose an existing step or type a new one.</small>
            </x-form-field>
        </div>
        @if (! $editing || in_array($question['type'], ['single', 'multi'], true))
            <div data-question-options>
                <x-form-field name="options" label="Choices, one per line" :required="true">
                    <textarea id="options" name="options" rows="8">{{ old('options', implode("\n", $question['options'])) }}</textarea>
                    <small>Renaming a choice does not change answers already collected.</small>
                </x-form-field>
            </div>
        @endif
        @if ($mustRequire)
            <input type="hidden" name="required" value="1"><p class="admin-panel-sub">This core question is always required.</p>
        @else
            <label class="checkbox-label"><input type="checkbox" name="required" value="1" @checked(old('required', $question['required']))><span>Required</span></label>
        @endif
        @if ($locked)
            <input type="hidden" name="active" value="1"><p class="admin-panel-sub">This core question is used for filtering and reporting, so it stays visible.</p>
        @else
            <label class="checkbox-label"><input type="checkbox" name="active" value="1" @checked($errors->any() ? old('active') : $question['active'])><span>Show on the survey</span></label>
        @endif
        <button class="button button-primary" type="submit">Save question</button>
    </form>
</section>
@endsection
