@props(['items', 'mobile' => false, 'services'])

@php
    $panels = [
        'about' => [
            ['Our story', route('about'), 'heart-handshake'],
            ['Meet our values', route('about').'#our-values', 'heart'],
            ['Caregiving opportunities', route('careers'), 'users'],
        ],
        'services' => array_map(
            fn ($slug, $service) => [$service['title'], route('services').'#'.$slug, $service['icon']],
            array_keys($services),
            $services,
        ),
        'families' => [
            ['How care starts', route('families').'#care-process', 'clipboard-list'],
            ['Bay Area coverage', route('families').'#coverage', 'map-pin'],
            ['Frequently asked questions', route('families').'#faq', 'circle-help'],
        ],
        'survey' => [
            ['All surveys', route('survey'), 'clipboard-list'],
            ['Families & Individuals', route('survey.show', 'families'), 'heart-handshake'],
            ['Caregivers & Professionals', route('survey.show', 'caregivers'), 'users'],
            ['Investors & Strategic Partners', route('survey.show', 'investors'), 'layout-dashboard'],
        ],
    ];
    $features = [
        'about' => ['Care begins with listening.', 'Get to know the people and values behind Xander Care.', route('about'), 'Our Story'],
        'services' => ['Support for daily life.', 'Explore the ways we plan to help older adults and families at home.', route('services'), 'View Planned Services'],
        'families' => ['Exploring care for someone?', 'Share your city or ZIP code and tell us what kind of support you need.', route('contact', ['type' => 'care']), 'Ask About Care'],
        'survey' => ['Help shape our services.', 'Share your needs and expectations as we prepare to launch in the Bay Area.', route('survey'), 'Open Community Survey'],
    ];
@endphp

<nav class="{{ $mobile ? 'mobile-nav' : 'desktop-nav' }}" aria-label="{{ $mobile ? 'Mobile navigation' : 'Main navigation' }}" data-smart-nav>
    @foreach ($items as $name => $item)
        @if ($item['visible'])
            @if (isset($panels[$name]))
                <details class="nav-group" data-nav-group>
                    <summary @class(['nav-item', 'nav-active' => request()->routeIs($name, $name.'.*')])>
                        {{ $item['label'] }} <x-icon name="chevron-down" />
                    </summary>
                    <div class="nav-panel">
                        <div class="nav-panel-links">
                            <p class="nav-panel-title">{{ $item['label'] }}</p>
                            <ul @class(['nav-panel-list', 'nav-panel-list-wide' => $name === 'services'])>
                                @foreach ($panels[$name] as [$label, $href, $icon])
                                    <li><a href="{{ $href }}"><span class="nav-icon"><x-icon :name="$icon" /></span> {{ $label }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="nav-feature">
                            <strong>{{ $features[$name][0] }}</strong>
                            <p>{{ $features[$name][1] }}</p>
                            <a class="text-link" href="{{ $features[$name][2] }}">{{ $features[$name][3] }}</a>
                        </div>
                    </div>
                </details>
            @else
                <a class="nav-item" href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endif
        @endif
    @endforeach
    @if ($mobile)
        <a class="nav-item" href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Get in Touch</a>
    @endif
</nav>
