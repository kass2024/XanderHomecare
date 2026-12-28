@props(['preview' => false])
@php
    $services = $site->services();
    $visible = $preview
        ? array_filter($services, fn ($service) => $service['featured'])
        : $services;
@endphp
@if ($visible)
    <div class="service-grid">
        @foreach ($visible as $slug => $service)
            <article class="service-card" @unless($preview) id="{{ $slug }}" @endunless>
                <span class="service-icon"><x-icon :name="$service['icon']" /></span>
                <h3>{{ $service['title'] }}</h3>
                <p>{{ $service['description'] }}</p>
                @unless ($preview)
                    <a class="text-link service-link" href="{{ route('contact', ['type' => 'care', 'service' => $slug]) }}">Ask about {{ strtolower($service['title']) }}</a>
                @endunless
            </article>
        @endforeach
    </div>
@endif
