@extends('layouts.site')
@section('title', 'Compassionate Home Care in the Bay Area')

@section('publicity')
    @if(($site->showsOnHomepage('banners') || $preview?->type === 'banner') && $items->get('banner', collect())->isNotEmpty())
        @include('home.banners', ['banners' => $items['banner']])
    @endif
@endsection

@section('content')
@php
    $shown = fn ($section, $type) => $site->showsOnHomepage($section) || $preview?->type === $type;
@endphp

@if($preview)
    <div class="homepage-preview"><div class="wrap">Admin preview of {{ $preview->title }}. <a href="{{ route('admin.homepage.edit', [$preview->type, $preview]) }}">Return to editor</a></div></div>
@endif

@if($shown('updates', 'update') && $items->get('update', collect())->isNotEmpty())
    @include('home.updates', ['updates' => $items['update']])
@endif

@include('home.hero')

@if($shown('coverage', 'coverage'))
    <div class="coverage-strip">
        <div class="wrap coverage-inner">
            <div class="coverage-heading"><x-icon name="map-pin" /> <strong>{{ $copy['coverage_title'] }}</strong></div>
            <ul aria-label="{{ $copy['coverage_title'] }}">
                @foreach(preg_split('/\R/', $copy['coverage_places'], -1, PREG_SPLIT_NO_EMPTY) as $area)
                    <li>{{ $area }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if($shown('services', 'services'))
    <section class="section home-services" id="planned-services">
        <div class="wrap">
            <div class="section-heading section-heading-split">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> {{ $copy['services_label'] }}</p>
                    <h2>{{ $copy['services_title'] }}</h2>
                    <p>{{ $copy['services_intro'] }}</p>
                </div>
                <a class="button button-outline" href="{{ $copy['services_url'] }}">{{ $copy['services_button'] }}</a>
            </div>
            <x-service-grid :preview="true" />
            <p class="section-note">{{ $copy['services_note'] }}</p>
        </div>
    </section>
@endif

@if($shown('photos', 'photo') && $items->get('photo', collect())->isNotEmpty())
    <section class="section home-photo-section" id="life-at-home">
        <div class="wrap">
            <div class="section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> {{ $copy['photos_label'] }}</p>
                <h2>{{ $copy['photos_title'] }}</h2>
                <p>{{ $copy['photos_intro'] }}</p>
            </div>
            <div class="home-photo-grid">
                @foreach($items['photo'] as $photo)
                    <article class="home-photo-card">
                        @if($photo->imageUrl())
                            <img src="{{ $photo->imageUrl() }}" alt="{{ $photo->image_alt }}" width="640" height="410" loading="lazy">
                        @endif
                        <div>
                            <h3>{{ $photo->title }}</h3>
                            @if($photo->summary)<p>{{ $photo->summary }}</p>@endif
                            @if($photo->url)<a class="text-link" href="{{ $photo->url }}">{{ $photo->link_label }}</a>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if($shown('approach', 'approach'))
    <section class="section listening-section">
        <div class="wrap listening-layout">
            <div class="listening-photo">
                <img src="{{ $site->homepagePhoto('approach', asset('images/home-care-small.webp')) }}" width="768" height="512" alt="{{ $copy['approach_alt'] }}" loading="lazy">
            </div>
            <div class="section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> {{ $copy['approach_label'] }}</p>
                <h2>{{ $copy['approach_title'] }}</h2>
                <p>{{ $copy['approach_intro'] }}</p>
                <a class="text-link" href="{{ $copy['approach_url'] }}">{{ $copy['approach_button'] }}</a>
            </div>
        </div>
    </section>
@endif

@if($shown('survey', 'survey'))
    <section class="section home-survey" id="community-survey">
        <div class="wrap">
            <div class="home-survey-band">
                <p class="eyebrow"><span class="eyebrow-line"></span> {{ $copy['survey_label'] }}</p>
                <h2>{{ $copy['survey_title'] }}</h2>
                <p>{{ $copy['survey_intro'] }}</p>
                <a class="button button-light" href="{{ $copy['survey_url'] }}">{{ $copy['survey_button'] }}</a>
            </div>
            <x-survey-cards :surveys="App\Models\Survey::query()->where('active', true)->orderBy('id')->get()" />
        </div>
    </section>
@endif

@if($shown('faqs', 'faq') && $items->get('faq', collect())->isNotEmpty())
    <section class="section">
        <div class="wrap faq-layout">
            <div class="section-heading">
                <p class="eyebrow"><span class="eyebrow-line"></span> {{ $copy['faq_label'] }}</p>
                <h2>{{ $copy['faq_title'] }}</h2>
                <a class="text-link" href="{{ $copy['faq_url'] }}">{{ $copy['faq_button'] }}</a>
            </div>
            <x-family-faq :items="$items['faq']->map(fn ($faq) => [$faq->title, $faq->summary])->all()" />
        </div>
    </section>
@endif
@endsection
