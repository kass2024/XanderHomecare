@php($navigation = $site->navigation())
<!doctype html>
<html lang="en" data-theme="{{ $site->colorScheme() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $site->themeColor() }}">
    <meta name="description" content="@yield('description', 'Xander Care is preparing to offer compassionate nonmedical home care in the San Francisco Bay Area.')">
    <title>@yield('title', 'Compassionate Home Care') | Xander Care</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top">
    <a class="skip-link" href="#main">Skip to content</a>
    <div class="header-utility">
        <div class="wrap header-utility-inner">
            <span><x-icon name="map-pin" /> San Francisco Bay Area</span>
            <div class="header-utility-links">
                <a href="tel:{{ $site->telephone() }}">{{ $site->setting('phone') }}</a>
                <a class="header-utility-email" href="mailto:{{ $site->setting('email') }}">{{ $site->setting('email') }}</a>
            </div>
        </div>
    </div>
    @yield('publicity')
    <header class="site-header">
        <div class="wrap header-row">
            <a class="brand" href="{{ route('home') }}">
                <x-brand-logo />
            </a>

            <x-site-navigation :items="$navigation" :services="$site->services()" />

            <div class="header-actions">
                <a class="header-phone" href="tel:{{ $site->telephone() }}" aria-label="Call {{ $site->setting('phone') }}">
                    <x-icon name="phone" />
                </a>
                <a class="button button-primary header-contact" href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Get in Touch</a>

                <details class="mobile-menu" data-mobile-menu>
                    <summary aria-label="Toggle navigation"><x-icon name="menu" /><x-icon name="x" /></summary>
                    <x-site-navigation :items="$navigation" :services="$site->services()" :mobile="true" />
                </details>
            </div>
        </div>
    </header>

    <main id="main">
        @yield('content')
    </main>

    <x-site-footer :site="$site" :navigation="$navigation" />
</body>
</html>
