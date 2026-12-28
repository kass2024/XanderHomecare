@extends('layouts.admin')
@section('title', 'Website settings')

@section('body')
<header class="admin-title"><div><h1>Website settings</h1><p>Edit the hero, contact details, and navigation.</p></div></header>

<form class="admin-editor" method="post" enctype="multipart/form-data" action="{{ route('admin.website.update') }}">
    @csrf
    @method('PATCH')

    <section class="admin-panel" id="homepage-settings">
        <div class="admin-panel-head"><h2>Homepage</h2></div>
        <div class="admin-field-grid">
            @foreach (['hero_heading' => 'Headline', 'hero_accent' => 'Second line'] as $key => $label)
                <x-form-field :name="$key" :label="$label"><input id="{{ $key }}" name="{{ $key }}" maxlength="70" value="{{ old($key, $site->setting($key)) }}" required></x-form-field>
            @endforeach
            <x-form-field name="hero_intro" label="Introductory text" class="full-field"><textarea id="hero_intro" name="hero_intro" rows="3" maxlength="320" required>{{ old('hero_intro', $site->setting('hero_intro')) }}</textarea></x-form-field>
        </div>
        <div class="admin-video">
            @if ($site->videoUrl())
                <video controls playsinline muted preload="none" poster="{{ asset('images/home-care-small.webp') }}" src="{{ $site->videoUrl() }}" aria-label="Current homepage video"></video>
            @else
                <img src="{{ asset('images/home-care-small.webp') }}" width="768" height="512" alt="Current homepage photo">
            @endif
            <div>
                <input type="hidden" name="video_enabled" value="0">
                <label class="checkbox-label"><input type="checkbox" name="video_enabled" value="1" @checked(old('video_enabled', $site->setting('video_enabled')))> Show homepage video</label>
                <x-form-field name="video" label="Upload a single replacement video"><input id="video" name="video" type="file" accept="video/mp4,.mp4"><small>MP4, up to 24 MB. This replaces the scene playlist until you restore it.</small></x-form-field>
                <a class="text-link" href="{{ route('admin.homepage.items', 'scene') }}">Manage the scene playlist</a>
                @if ($site->hero_video)
                    <label class="checkbox-label"><input type="checkbox" name="reset_video" value="1"> Restore the homepage scene playlist</label>
                @endif
            </div>
        </div>
    </section>

    <section class="admin-panel" id="contact-settings">
        <div class="admin-panel-head"><h2>Contact details</h2></div>
        <div class="admin-field-grid">
            <x-form-field name="email" label="Public contact email"><input id="email" name="email" type="email" maxlength="254" value="{{ old('email', $site->setting('email')) }}" required></x-form-field>
            <x-form-field name="phone" label="Phone and WhatsApp number"><input id="phone" name="phone" type="tel" maxlength="27" value="{{ old('phone', $site->setting('phone')) }}" required><small>Include the country code, for example +1.</small></x-form-field>
            <x-form-field name="instagram" label="Instagram URL" class="full-field"><input id="instagram" name="instagram" type="url" maxlength="250" value="{{ old('instagram', $site->setting('instagram')) }}" required></x-form-field>
        </div>
    </section>

    <section class="admin-panel" id="map-and-social-settings">
        <div class="admin-panel-head"><h2>Map, footer, and social profiles</h2></div>
        <div class="admin-field-grid">
            <x-form-field name="service_area" label="Area shown on the map link"><input id="service_area" name="service_area" maxlength="160" value="{{ old('service_area', $site->setting('service_area')) }}" required></x-form-field>
            <x-form-field name="footer_tagline" label="Footer tagline"><input id="footer_tagline" name="footer_tagline" maxlength="160" value="{{ old('footer_tagline', $site->setting('footer_tagline')) }}" required></x-form-field>
            @foreach(config('care.social_profiles') as $key => $profile)
                <x-form-field :name="$key" :label="$profile['label'].' URL (optional)'">
                    <input id="{{ $key }}" name="{{ $key }}" type="url" maxlength="250" value="{{ old($key, $site->setting($key)) }}">
                </x-form-field>
            @endforeach
        </div>
    </section>

    <section class="admin-panel" id="navigation-settings">
        <div class="admin-panel-head"><h2>Navigation</h2></div>
        <p class="admin-section-help">Lower positions appear first. Each visible menu item also appears in the footer.</p>
        <div class="admin-navigation-grid">
            @foreach ($site->navigation() as $name => $item)
                <div class="admin-nav-row">
                    <label class="field"><span>{{ config('care.navigation')[$name]['label'] }} label</span><input name="navigation[{{ $name }}][label]" maxlength="24" value="{{ old('navigation.'.$name.'.label', $item['label']) }}" required></label>
                    <label class="field"><span>Position</span><input name="navigation[{{ $name }}][position]" type="number" min="1" max="100" value="{{ old('navigation.'.$name.'.position', $item['position']) }}" required></label>
                    <label class="checkbox-label"><input name="navigation[{{ $name }}][visible]" type="hidden" value="0"><input name="navigation[{{ $name }}][visible]" type="checkbox" value="1" @checked(old('navigation.'.$name.'.visible', $item['visible']))> Visible</label>
                </div>
            @endforeach
        </div>
    </section>
    <div class="admin-save"><button class="button button-primary" type="submit">Publish Website Settings</button></div>
</form>
@endsection
