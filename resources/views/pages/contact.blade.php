@extends('layouts.site')
@section('title', 'Contact Us')

@section('content')
<x-page-hero eyebrow="Contact" title="Let’s start a conversation." image="images/care-companionship-poster.webp">
    Ask about planned services, future caregiving opportunities, or launch updates.
</x-page-hero>

<section class="section contact-section">
    <div class="wrap contact-layout">
        <aside class="contact-sidebar">
            <h2>Contact details</h2>
            <x-contact-links />

            <div class="contact-area">
                <x-icon name="map-pin" />
                <div><h3>Planned service area</h3><p>San Francisco County, Marin County, the East Bay, and the wider San Francisco Bay Area.</p></div>
            </div>
        </aside>

        @if (session('status'))
            @php($sent = session('inquiry_sent', []))
            <div class="form-panel form-success" id="form" role="status">
                <span class="form-success-icon"><x-icon name="circle-check" /></span>
                <p class="eyebrow">Message sent</p>
                <h2>Thank you{{ ! empty($sent['name']) ? ', '.$sent['name'] : '' }}!</h2>
                <p class="form-success-lead">{{ session('status') }}</p>
                @if ($sent)
                    <dl class="form-success-details">
                        <div><dt>Reference</dt><dd>#{{ $sent['reference'] }}</dd></div>
                        @if ($sent['email'])<div><dt>Confirmation sent to</dt><dd>{{ $sent['email'] }}</dd></div>@endif
                        @if ($sent['services'])
                            <div class="form-success-services">
                                <dt>Services</dt>
                                <dd>@foreach ($sent['services'] as $title)<span>{{ $title }}</span>@endforeach</dd>
                            </div>
                        @endif
                    </dl>
                @endif
                <div class="button-group">
                    <a class="button button-primary" href="{{ route('home') }}">Back to Home</a>
                    <a class="button button-outline" href="{{ route('contact', ['new' => 1]) }}#form">Send Another Message</a>
                </div>
            </div>
        @else
        <div class="form-panel" id="form">
            <h2>Send us a message</h2>

            @if ($errors->any())
                <div class="form-errors" role="alert">Please review the highlighted fields and try again.</div>
            @endif

            <p class="form-intro">Fields marked with <span class="required-mark">*</span> are required.</p>
            <form method="post" action="{{ route('contact.store') }}#form"
                x-data="inquiryForm" x-on:submit="submit" x-on:pageshow.window="resetSubmit">
                @csrf
                <div class="form-grid">
                    <x-form-field name="name" label="Full name" :required="true">
                        <input name="name" id="name" type="text" autocomplete="name" maxlength="120" required
                            value="{{ old('name') }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    </x-form-field>

                    <x-form-field name="email" label="Email" :required="true">
                        <input name="email" id="email" type="email" autocomplete="email" maxlength="254" required
                            value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    </x-form-field>

                    <x-form-field name="phone" label="Phone number (optional)">
                        <input name="phone" id="phone" type="tel" autocomplete="tel" maxlength="32"
                            value="{{ old('phone') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    </x-form-field>

                    <x-form-field name="location" label="City or ZIP code" :required="true">
                        <input name="location" id="location" type="text" placeholder="e.g. San Francisco or 94110" maxlength="100" required
                            value="{{ old('location') }}" @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                    </x-form-field>

                    <x-form-field name="inquiry_type" label="Inquiry type" :required="true" class="full-field">
                        <select name="inquiry_type" id="inquiry_type" required
                            @error('inquiry_type') aria-invalid="true" aria-describedby="inquiry_type-error" @enderror>
                            <option value="">Select a topic</option>
                            @foreach ($types as $key => $label)
                                <option value="{{ $key }}" @selected(old('inquiry_type', $selectedType) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-form-field>

                    <x-service-picker class="full-field" :services="$services" :selected="$errors->any() ? old('services', []) : $selectedServices" />

                    <x-form-field name="message" label="Message" :required="true" class="full-field">
                        <textarea name="message" id="message" rows="5" minlength="10" maxlength="2000" required
                            placeholder="How can we help?" x-ref="message" x-on:input="countMessage"
                            aria-describedby="message-help @error('message') message-error @enderror"
                            @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                        <small class="message-help" id="message-help">Up to 2,000 characters<span class="message-count" x-cloak> · <span x-text="length"></span> used</span></small>
                    </x-form-field>
                </div>

                <label class="checkbox-label"><input type="checkbox" name="launch_updates" value="1" @checked(old('launch_updates'))>
                    <span>I’d like to receive launch updates by email (optional).</span>
                </label>
                @error('launch_updates') <p class="field-error">{{ $message }}</p> @enderror

                <p class="contact-note">Please leave out medical records, financial information, and other sensitive details. For an emergency, call 911.</p>
                <button class="button button-primary" type="submit" x-bind:disabled="sending">
                    <span x-show="!sending">Send Message</span><span x-show="sending" x-cloak>Sending…</span>
                </button>
            </form>
        </div>
        @endif
    </div>
</section>
@endsection
