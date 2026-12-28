@extends('layouts.site')
@section('title', 'About Us')

@section('content')
<x-page-hero eyebrow="Our Story" title="Care built around the person." image="images/home-care-small.webp">
    Every person deserves to feel safe, respected, and cared for in the place they call home.
</x-page-hero>

<section class="section">
    <div class="wrap split-content">
        <div class="prose-block">
            <h2>How Xander Care began</h2>
            <p>Jean de Dieu Hakizimana founded Xander Care after years of hands-on caregiving. He saw how much dependable help with daily life could mean to older adults and their families.</p>
            <p>That experience shaped a service built around each person’s routines, preferences, and relationships. We’re preparing to serve families in San Francisco County, Marin County, and the East Bay once required licensing and approvals are in place.</p>
            <a class="button button-primary" href="{{ route('survey') }}">Help Shape Our Services</a>
        </div>
        <aside class="story-card">
            <span class="service-icon"><x-icon name="heart" /></span>
            <h2>Our mission</h2>
            <p>Help older adults maintain dignity, independence, and meaningful daily routines at home through compassionate nonmedical support.</p>
        </aside>
    </div>
</section>

<section class="section tint-section" id="our-values">
    <div class="wrap">
        <div class="section-heading"><h2>What we stand for</h2></div>
        <div class="value-grid">
            @foreach ([
                ['heart', 'Compassion', 'Approach each person with warmth, patience, and a willingness to listen.'],
                ['shield-check', 'Professionalism', 'Set clear expectations and follow through in every interaction.'],
                ['circle-check', 'Reliability', 'Be consistent, show up as agreed, and communicate clearly.'],
                ['person-standing', 'Dignity', 'Respect each person’s choices, independence, and daily routines.'],
                ['users', 'Cultural Respect', 'Make room for the languages, traditions, and preferences that shape life at home.'],
            ] as [$icon, $title, $description])
                <article class="service-card">
                    <span class="service-icon"><x-icon :name="$icon" /></span>
                    <h3>{{ $title }}</h3>
                    <p>{{ $description }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<x-contact-cta title="We’d love to hear from you.">Ask about our plans or tell us what support would make a difference for your family.</x-contact-cta>
@endsection
