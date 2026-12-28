@php
    $scenes = $items->get('scene', collect())->filter(fn ($scene) => $scene->videoUrl());
    $override = $site->hero_video && $preview?->type !== 'scene';
    $playlist = $override
        ? [['title' => 'Home care', 'src' => $site->videoUrl(), 'poster' => null, 'seconds' => null]]
        : $scenes->map(fn ($scene) => ['title' => $scene->title, 'src' => $scene->videoUrl(), 'poster' => $scene->imageUrl(960), 'seconds' => $scene->seconds])->values()->all();
    $enabled = ($site->setting('video_enabled') || $preview?->type === 'scene') && count($playlist) > 0;
    $poster = $site->homepagePhoto('poster', $enabled ? ($playlist[0]['poster'] ?? null) : null) ?? asset('images/home-care.webp');
@endphp

<section class="video-hero homepage-masthead" aria-labelledby="home-heading" @if($enabled) data-home-video @endif @if($preview) data-preview @endif>
    <picture class="hero-media" aria-hidden="true">
        <img src="{{ $poster }}" width="1536" height="1024" fetchpriority="high" alt="{{ $copy['hero_poster_alt'] }}" data-hero-poster>
    </picture>
    @if($enabled)
        <video class="hero-media" data-hero-player muted playsinline preload="none" aria-hidden="true"></video>
        @if(count($playlist) > 1)
            <video class="hero-media" data-hero-player muted playsinline preload="none" aria-hidden="true"></video>
        @endif
        <template data-home-scenes>
            @foreach($playlist as $scene)
                <span data-src="{{ $scene['src'] }}" data-title="{{ $scene['title'] }}" data-poster="{{ $scene['poster'] }}" data-seconds="{{ $scene['seconds'] }}"></span>
            @endforeach
        </template>
    @endif
    <div class="hero-shade"></div>
    <div class="wrap video-hero-inner">
        <div class="video-hero-copy">
            <p class="eyebrow"><x-icon name="map-pin" /> {{ $copy['hero_area'] }}</p>
            <h1 id="home-heading">{{ $site->setting('hero_heading') }}<br><em>{{ $site->setting('hero_accent') }}</em></h1>
            <p class="video-hero-intro">{{ $site->setting('hero_intro') }}</p>
            <div class="button-group">
                <a class="button button-light" href="{{ $copy['hero_primary_url'] }}">{{ $copy['hero_primary'] }}</a>
                <a class="button button-hero-outline" href="{{ $copy['hero_secondary_url'] }}">{{ $copy['hero_secondary'] }}</a>
            </div>
        </div>
        @if($enabled)
            <div class="hero-scene-controls" data-scene-controls hidden>
                @if(count($playlist) > 1)
                    <button type="button" data-scene-prev aria-label="Previous home-care scene"><x-icon name="chevron-left" /></button>
                    <span class="scene-title" data-scene-title>{{ $playlist[0]['title'] }}</span>
                    <button type="button" data-scene-next aria-label="Next home-care scene"><x-icon name="chevron-right" /></button>
                @endif
                <button class="video-toggle" data-video-toggle type="button">
                    <x-icon name="play" /><x-icon name="pause" />
                    <span data-video-label>Play video</span>
                </button>
            </div>
        @endif
    </div>
</section>
