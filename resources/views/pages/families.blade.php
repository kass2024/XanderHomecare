@extends('layouts.site')
@section('title', 'For Families')

@section('content')
<x-page-hero eyebrow="For Families" title="A clear, personal approach to care." image="images/homepage/everyday-support.webp">
    Here’s what to expect when you reach out and how we plan to work with families after launch.
</x-page-hero>

<section class="section" id="care-process">
    <div class="wrap split-content">
        <div class="section-heading">
            <h2>What to expect</h2>
            <p>Sending an inquiry starts a conversation. We’ll discuss whether our planned services fit your family’s needs and confirm availability individually.</p>
            <a class="button button-primary" href="{{ route('contact', ['type' => 'care']) }}">Tell Us What You Need</a>
        </div>
        <ol class="steps">
            @foreach (config('care.steps') as [$step, $description])
                <li><span aria-hidden="true">{{ $loop->iteration }}</span><div><h3>{{ $step }}</h3><p>{{ $description }}</p></div></li>
            @endforeach
        </ol>
    </div>
</section>

<section class="section tint-section" id="coverage">
    <div class="wrap split-content">
        <div class="section-heading">
            <p class="eyebrow"><x-icon name="map-pin" /> PLANNED SERVICE AREA</p>
            <h2>Local support across the Bay Area.</h2>
        </div>
        <div class="prose-block">
            <p>We’re preparing to serve families in {{ implode(', ', array_slice(config('care.areas'), 0, -1)) }}, and the wider San Francisco Bay Area.</p>
            <p>Share your city or ZIP code when you contact us. Availability will depend on location, care needs, and staffing.</p>
        </div>
    </div>
</section>

<section class="section" id="faq">
    <div class="wrap faq-layout">
        <div class="section-heading"><h2>Frequently asked questions</h2></div>
        <x-family-faq />
    </div>
</section>

<x-contact-cta type="care">Reach out with questions about support for yourself or a loved one.</x-contact-cta>
@endsection
