@props(['eyebrow', 'title', 'image' => null])
<section @class(['page-hero', 'page-hero-with-image' => $image])>
    <div class="wrap page-hero-inner">
        <div class="page-hero-copy">
            <p class="eyebrow"><span class="eyebrow-line"></span> {{ $eyebrow }}</p>
            <h1>{{ $title }}</h1>
            @if($slot->isNotEmpty())
                <p class="page-lead">{{ $slot }}</p>
            @endif
        </div>
        @if($image)
            <div class="page-hero-photo">
                <img src="{{ asset($image) }}" alt="" width="768" height="512" fetchpriority="high">
            </div>
        @endif
    </div>
</section>
