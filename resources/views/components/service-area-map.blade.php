@props(['site'])

<a class="service-map" href="{{ $site->mapUrl() }}">
    <div class="service-map-image">
        <img src="{{ asset('images/homepage/bay-area-coverage.webp') }}" width="1280" height="720"
            alt="Bay Area map highlighting Marin County, San Francisco, and the East Bay" loading="lazy" decoding="async">
    </div>
    <div class="service-map-caption">
        <span class="service-map-pin"><x-icon name="map-pin" /></span>
        <div>
            <strong>{{ $site->setting('service_area') }}</strong>
            <span class="service-map-action">Open in Google Maps <x-icon name="external-link" /></span>
        </div>
    </div>
</a>
