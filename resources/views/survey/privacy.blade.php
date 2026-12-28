@extends('layouts.site')
@section('title', 'Survey Privacy Notice')

@section('content')
<x-page-hero eyebrow="Community Survey" title="Survey privacy notice">
    How Xander Care collects and uses community survey responses.
</x-page-hero>

<section class="section">
    <div class="wrap survey-narrow survey-prose">
        <h2>Why we collect responses</h2>
        <p>We use survey responses to plan future non-medical home care services, understand community needs, and prepare our caregiver team. Participation is voluntary.</p>
        <h2>What we collect</h2>
        <p>We store your answers, the time you submitted them, the survey version, and the campaign link you used, if any. Your name, email, and phone number are optional and are saved only if you give permission for us to contact you. Please do not share medical records, diagnoses, Social Security numbers, or financial account information.</p>
        <h2>Who can see your responses</h2>
        <p>Responses are stored in a secured database that only authorized Xander Care administrators can access. We do not sell survey responses. Any reports we share outside Xander Care are combined summaries.</p>
        <h2>How long we keep responses</h2>
        <p>We review stored responses 12 months after submission and delete or anonymize them when they are no longer needed.</p>
        <h2>Your choices</h2>
        <p>You can ask us to correct or delete your response, or withdraw your permission to be contacted, at any time. Email <a class="text-link" href="mailto:{{ $site->setting('email') }}">{{ $site->setting('email') }}</a> or call {{ $site->setting('phone') }} and include your response ID if you have it.</p>
        <p><a class="button button-primary" href="{{ route('survey') }}">Back to the Community Survey</a></p>
    </div>
</section>
@endsection
