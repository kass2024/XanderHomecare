@extends('layouts.site')
@section('title', 'Community Survey')
@section('description', 'Help shape the future of home care in the Bay Area. Share your needs and expectations with Xander Care.')

@section('content')
<x-page-hero eyebrow="Community Survey" title="Help shape the future of home care." image="images/homepage/everyday-support.webp">
    We are listening to families, caregivers and community partners as we prepare to launch. Share your needs, preferences and expectations.
</x-page-hero>
<x-county-strip />

<section class="section">
    <div class="wrap">
        <div class="section-heading">
            <p class="eyebrow"><span class="eyebrow-line"></span> Choose your survey</p>
            <h2>Your voice matters.</h2>
            <p>We are building a home care service around the needs of our Bay Area community. Choose the survey that best describes you.</p>
        </div>
        @if ($surveys->isEmpty())
            <p class="info-note"><x-icon name="info" /> The community survey is currently closed. Please check back later.</p>
        @else
            <x-survey-cards :surveys="$surveys" />
        @endif
        <p class="survey-voluntary"><x-icon name="shield-check" /> Your participation is voluntary. You can respond anonymously. <a class="text-link" href="{{ route('survey.privacy') }}">Read our survey privacy notice</a></p>
    </div>
</section>

<section class="section tint-section">
    <div class="wrap">
        <div class="section-heading"><h2>How we use your feedback</h2></div>
        <div class="value-grid">
            <article class="service-card"><span class="service-icon"><x-icon name="heart-handshake" /></span><h3>Plan the right services</h3><p>Families help us understand which kinds of support are needed and where.</p></article>
            <article class="service-card"><span class="service-icon"><x-icon name="users" /></span><h3>Build a supportive workplace</h3><p>Caregivers help us think through schedules, training, and fair compensation.</p></article>
            <article class="service-card"><span class="service-icon"><x-icon name="map-pin" /></span><h3>Prepare for launch</h3><p>Partners and investors help us understand how the community might support Xander Care.</p></article>
        </div>
        <p class="section-note">These surveys are for planning only. They are not a booking, a job application, or an investment offer.</p>
    </div>
</section>
@endsection
