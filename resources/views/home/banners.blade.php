<section class="homepage-banners" aria-label="{{ $copy['banners_label'] }}" data-home-banners @if($preview) data-preview @endif>
    <div class="wrap">
        <div class="publicity-slides" data-banner-track tabindex="0" aria-label="{{ $copy['banners_label'] }}">
            @foreach($banners as $banner)
                @php($photo = $banner->imageUrl(480))
                <article @class(['home-banner', 'home-banner-with-photo' => $photo])>
                    <div class="home-banner-content">
                        <div>
                            @if($banner->label)<p class="eyebrow">{{ $banner->label }}</p>@endif
                            <h2>{{ $banner->title }}</h2>
                            @if($banner->summary)<p>{{ $banner->summary }}</p>@endif
                        </div>
                        @if($banner->url)<a class="button button-light" href="{{ $banner->url }}">{{ $banner->link_label }}</a>@endif
                    </div>
                    @if($photo)
                        <div class="publicity-photo">
                            <img src="{{ $photo }}" alt="{{ $banner->image_alt }}" width="640" height="380" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" fetchpriority="low">
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
