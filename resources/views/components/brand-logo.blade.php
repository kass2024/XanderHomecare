@props(['label' => 'Xander Care home', 'lazy' => false])

<span class="brand-logo">
    <img src="{{ Vite::asset('public/images/xander-care-logo.webp') }}" width="520" height="127" alt="{{ $label }}" @if($lazy) loading="lazy" @endif>
</span>
