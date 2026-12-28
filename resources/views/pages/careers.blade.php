@extends('layouts.site')
@section('title', 'Careers')
@section('description', 'Explore future non-medical caregiving opportunities with Xander Care in San Francisco, Marin, Alameda and Contra Costa counties.')

@section('content')
@php
    $interest = route('contact', ['type' => 'career']);
    $survey = route('survey.show', 'caregivers');
@endphp
<section class="page-hero page-hero-with-image">
    <div class="wrap page-hero-inner">
        <div class="page-hero-copy">
            <p class="eyebrow"><span class="eyebrow-line"></span> Careers at Xander Care</p>
            <h1>Make a difference. Build a career in care.</h1>
            <p class="page-lead">Help older adults live with dignity, independence, and comfort. Join our growing community of compassionate caregivers as we prepare to serve families across the Bay Area.</p>
            <div class="button-group career-hero-actions">
                <a class="button button-light" href="{{ $interest }}">Express Your Interest</a>
                <a class="button button-hero-outline" href="#opportunities">Explore Future Roles</a>
            </div>
            <p class="career-caption">Pre-launch interest only. We are not advertising confirmed vacancies at this time.</p>
        </div>
        <div class="page-hero-photo">
            <img src="{{ asset('images/homepage/daily-support.webp') }}" alt="Caregiver offering support to an older adult at home" width="768" height="512" fetchpriority="high">
        </div>
    </div>
</section>
<x-county-strip />

<section class="section" id="opportunities">
    <div class="wrap">
        <div class="section-heading">
            <p class="eyebrow"><span class="eyebrow-line"></span> Future opportunities</p>
            <h2>Find where your experience can make a difference.</h2>
            <p>We welcome expressions of interest from experienced caregivers and people interested in building a career in non-medical home care.</p>
        </div>
        <div class="value-grid">
            @foreach ([
                ['hand-heart', 'Home Care Aide / Caregiver', 'Assist older adults with daily routines, personal care, mobility, meal preparation, and light housekeeping.'],
                ['heart-handshake', 'Companion Caregiver', 'Offer conversation, meaningful activities, everyday assistance, and companionship in the comfort of home.'],
                ['clock', 'Respite & Overnight Caregiver', 'Help families plan breaks and support older adults during evening, weekend, or overnight routines.'],
            ] as [$icon, $role, $description])
                <article class="service-card">
                    <span class="service-icon"><x-icon :name="$icon" /></span>
                    <span class="career-tag">Future role</span>
                    <h3>{{ $role }}</h3>
                    <p>{{ $description }}</p>
                    <a class="text-link service-link" href="{{ $interest }}" aria-label="Express interest in {{ $role }} opportunities">Express Interest</a>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="section tint-section">
    <div class="wrap split-content">
        <div class="prose-block">
            <p class="eyebrow"><span class="eyebrow-line"></span> Our approach</p>
            <h2>Built by caregivers, for caregivers.</h2>
            <p>Xander Care grew from firsthand caregiving experiences. We know meaningful care begins with people who feel respected, heard, and supported at work.</p>
            <p>As we build our team, we want your input on compensation, scheduling, training, communication, and the resources you need to provide dependable care.</p>
            <p>Pay rates, employment terms, and benefits will be finalized and communicated when recruitment opens.</p>
            <a class="button button-primary" href="{{ $survey }}">Share Your Expectations</a>
        </div>
        <div class="career-values">
            <div><h3>Respect and recognition</h3><p>A workplace that values the experience, dedication, and dignity of caregivers.</p></div>
            <div><h3>Fair compensation and schedules</h3><p>Our goal is to develop competitive pay and thoughtfully planned schedules informed by caregiver feedback.</p></div>
            <div><h3>Support and professional growth</h3><p>We aim to build clear communication, ongoing learning, and a supportive team culture.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap split-content">
        <div class="section-heading">
            <p class="eyebrow"><span class="eyebrow-line"></span> Who we hope to meet</p>
            <h2>Bring compassion and reliability to every visit.</h2>
            <p>We welcome people who value respectful care, dependable communication, cultural awareness, and the independence of older adults.</p>
        </div>
        <div class="prose-block">
            <ul class="career-list">
                @foreach ([
                    'Caregivers with home care, assisted living, or family caregiving experience.',
                    'Home Care Aides, CNAs, HHAs, and people exploring entry-level non-medical caregiving opportunities.',
                    'People interested in weekday, weekend, evening, or overnight schedules.',
                    'People comfortable serving one or more of our planned Bay Area counties.',
                ] as $item)
                    <li><x-icon name="circle-check" /> <span>{{ $item }}</span></li>
                @endforeach
            </ul>
            <p>Any future job requirements, training, screening, registration, and eligibility requirements will be confirmed before hiring.</p>
        </div>
    </div>
</section>

<section class="section tint-section">
    <div class="wrap">
        <div class="section-heading">
            <p class="eyebrow"><span class="eyebrow-line"></span> Get started</p>
            <h2>Your journey with Xander Care.</h2>
        </div>
        <ol class="career-steps">
            <li><strong>Step 1</strong><h3>Introduce yourself</h3><p>Tell us about your caregiving experience, preferred counties, availability, and contact information.</p></li>
            <li><strong>Step 2</strong><h3>Share your expectations</h3><p>Help us understand your preferred pay, shifts, benefits, and workplace support.</p></li>
            <li><strong>Step 3</strong><h3>Stay connected</h3><p>With your permission, we may contact you as future roles and formal recruitment become available.</p></li>
        </ol>
    </div>
</section>

<section class="section">
    <div class="wrap faq-layout">
        <div class="section-heading">
            <p class="eyebrow"><span class="eyebrow-line"></span> Frequently asked questions</p>
            <h2>Questions about caregiving careers?</h2>
        </div>
        <x-family-faq :items="[
            ['Are you hiring right now?', 'We are preparing to launch and gathering expressions of interest. This is not a job offer, formal application, or guarantee of employment.'],
            ['How much will caregivers be paid?', 'Compensation has not yet been finalized. Tell us your expected gross hourly rate when you express interest.'],
            ['Can I express interest without prior professional experience?', 'Yes. We welcome people exploring caregiving and experienced professionals. Eligibility and training requirements will be confirmed for future roles.'],
            ['Where will caregivers work?', 'Our planned service area includes San Francisco, Marin, Alameda, and Contra Costa counties. Future assignments will depend on client needs, availability, and the locations you are willing to serve.'],
            ['What information should I provide?', 'Share your experience, location, schedule preferences, salary expectations, and contact details if you want follow-up. Do not send Social Security numbers, identity documents, or sensitive medical information through the inquiry form.'],
        ]" />
    </div>
</section>

<section class="section cta-section">
    <div class="wrap cta-inner">
        <div>
            <h2>Help shape a better workplace for caregivers.</h2>
            <p>Share your career interests and expectations. Together, we can build a home care team grounded in compassion, dignity, and respect.</p>
        </div>
        <a class="button button-light" href="{{ $survey }}">Join Our Caregiver Interest List</a>
    </div>
</section>
@endsection
