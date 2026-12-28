@extends('layouts.site')
@section('title', 'Thank You')

@section('content')
<section class="section survey-section">
    <div class="wrap survey-narrow">
        <div class="form-panel form-success" role="status">
            <span class="form-success-icon"><x-icon name="circle-check" /></span>
            <p class="eyebrow">Survey received</p>
            <h1 class="survey-thanks-title">Thank you for your feedback!</h1>
            <p class="form-success-lead">{{ $survey->confirmation }}</p>
            <dl class="form-success-details">
                <div><dt>Survey</dt><dd>{{ $survey->title }}</dd></div>
                <div><dt>Response ID</dt><dd>{{ $responseId }}</dd></div>
            </dl>
            <p class="section-note">Keep this response ID if you would like us to correct or delete your response later.</p>
            <div class="button-group">
                <a class="button button-primary" href="{{ route('home') }}">Back to Home</a>
                <a class="button button-outline" href="{{ route('survey') }}">See Other Surveys</a>
            </div>
        </div>
    </div>
</section>
@endsection
