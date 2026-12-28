<!doctype html>
<html lang="en" data-theme="{{ $site->colorScheme() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $site->themeColor() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | Xander Care</title>
    <link rel="icon" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <a class="skip-link" href="#admin-main">Skip to content</a>
    @auth
        @php($newInquiries = $adminNewInquiriesCount ?? 0)
        <div class="admin-shell" x-data="adminShell">
            <aside class="admin-sidebar" :class="{ 'is-open': navOpen }">
                <div class="admin-sidebar-head">
                    <a class="admin-logo" href="{{ route('admin.dashboard') }}">
                        <x-brand-logo label="Xander Care dashboard" />
                    </a>
                    <button type="button" class="admin-mobile-close" @click="closeNav" aria-label="Close navigation">
                        <x-icon name="x" />
                    </button>
                </div>

                <div class="admin-nav-groups">
                    <div class="admin-nav-group">
                        <span class="admin-nav-label">Workspace</span>
                        <nav aria-label="Workspace navigation">
                            <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                                <x-icon name="layout-dashboard" />
                                <span>Overview</span>
                            </a>
                            <a href="{{ route('admin.inquiries') }}" @if(request()->routeIs('admin.inquir*')) aria-current="page" @endif>
                                <x-icon name="inbox" />
                                <span>Inquiries</span>
                                @if($newInquiries > 0)
                                    <span class="admin-nav-badge" aria-label="{{ $newInquiries }} new">{{ $newInquiries }}</span>
                                @endif
                            </a>
                            <a href="{{ route('admin.people', 'customers') }}" @if(request()->routeIs('admin.people*') && request()->route('kind') === 'customers') aria-current="page" @endif>
                                <x-icon name="users" />
                                <span>Customers</span>
                            </a>
                            <a href="{{ route('admin.people', 'workers') }}" @if(request()->routeIs('admin.people*') && request()->route('kind') === 'workers') aria-current="page" @endif>
                                <x-icon name="person-standing" />
                                <span>Workers</span>
                            </a>
                            <a href="{{ route('admin.surveys.dashboard') }}" @if(request()->routeIs('admin.surveys.*')) aria-current="page" @endif>
                                <x-icon name="clipboard-list" />
                                <span>Community Survey</span>
                            </a>
                            <a href="{{ route('admin.email') }}" @if(request()->routeIs('admin.email*')) aria-current="page" @endif>
                                <x-icon name="mail" />
                                <span>Email</span>
                            </a>
                        </nav>
                    </div>

                    <div class="admin-nav-group">
                        <span class="admin-nav-label">Publishing</span>
                        <nav aria-label="Publishing navigation">
                            <a href="{{ route('admin.homepage') }}" @if(request()->routeIs('admin.homepage*')) aria-current="page" @endif>
                                <x-icon name="image" />
                                <span>Homepage</span>
                            </a>
                            <a href="{{ route('admin.website') }}" @if(request()->routeIs('admin.website')) aria-current="page" @endif>
                                <x-icon name="panel-top" />
                                <span>Website</span>
                            </a>
                            <a href="{{ route('admin.services') }}" @if(request()->routeIs('admin.services')) aria-current="page" @endif>
                                <x-icon name="heart-handshake" />
                                <span>Services</span>
                            </a>
                        </nav>
                    </div>

                    <div class="admin-nav-group">
                        <span class="admin-nav-label">Security</span>
                        <nav aria-label="Account navigation">
                            <a href="{{ route('admin.account') }}" @if(request()->routeIs('admin.account')) aria-current="page" @endif>
                                <x-icon name="lock-keyhole" />
                                <span>Account</span>
                            </a>
                        </nav>
                    </div>
                </div>

                <div class="admin-sidebar-actions">
                    <a href="{{ route('home') }}" target="_blank" rel="noopener">
                        <x-icon name="external-link" />
                        <span>View live site</span>
                    </a>
                    <form action="{{ route('admin.logout') }}" method="post">
                        @csrf
                        <button type="submit">
                            <x-icon name="log-out" />
                            <span>Sign out</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="admin-workspace">
                <header class="admin-topbar">
                    <div class="admin-topbar-left">
                        <button type="button" class="admin-mobile-toggle" @click="toggleNav" aria-label="Toggle navigation">
                            <x-icon name="menu" />
                        </button>
                        <div class="admin-breadcrumb">
                            <span class="admin-breadcrumb-root">Xander Care</span>
                            <x-icon name="chevron-right" />
                            <span class="admin-breadcrumb-current">@yield('title', 'Overview')</span>
                        </div>
                    </div>

                    <form class="admin-quick-search" action="{{ route('admin.inquiries') }}" method="get" role="search">
                        <label class="sr-only" for="topbar-inquiry-search">Search inquiries</label>
                        <input id="topbar-inquiry-search" type="search" name="search" placeholder="Search inquiries by name, email, or city..." maxlength="120" value="{{ request()->routeIs('admin.inquiries') ? request('search') : '' }}">
                        <button type="submit">Search</button>
                    </form>

                    <div class="admin-topbar-right">
                        <a class="admin-live-pill" href="{{ route('home') }}" target="_blank" rel="noopener">
                            <span class="admin-live-dot" aria-hidden="true"></span>
                            <span>Live site</span>
                        </a>
                        <a class="admin-user-pill" href="{{ route('admin.account') }}">
                            <span class="admin-user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->email, 0, 1)) }}</span>
                            <span class="admin-user-email">{{ auth()->user()->email }}</span>
                        </a>
                    </div>
                </header>

                <main class="admin-content" id="admin-main">
                    @include('admin.feedback')
                    @yield('body')
                </main>
            </div>
        </div>
    @else
        <main class="admin-signin" id="admin-main">
            @yield('body')
        </main>
    @endauth
</body>
</html>
