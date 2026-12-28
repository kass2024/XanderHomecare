@props(['site', 'navigation'])

@php($copy = $site->homepageCopy())

<footer class="site-footer" id="contact-area">
    <div class="footer-main">
        <img class="footer-background" src="{{ asset('images/home-care-small.webp') }}" width="768" height="512" alt="" loading="lazy" decoding="async">
        <div class="wrap footer-grid">
            <div class="footer-identity">
                <a class="footer-brand brand" href="{{ route('home') }}">
                    <x-brand-logo :lazy="true" />
                </a>
                <p>{{ $site->setting('footer_tagline') }}</p>
            </div>

            <nav class="footer-navigation" aria-label="Footer navigation">
                <h2 class="footer-heading">Quick links</h2>
                <ul>
                    @foreach($navigation as $name => $item)
                        @if($item['visible'] && $name !== 'survey')
                            <li>
                                <a href="{{ route($name) }}" @if(request()->routeIs($name)) aria-current="page" @endif>
                                    <x-icon name="chevron-right" /> <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                    <li>
                        <a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>
                            <x-icon name="chevron-right" /> <span>Contact</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('survey') }}" @if(request()->routeIs('survey', 'survey.*')) aria-current="page" @endif>
                            <x-icon name="chevron-right" /> <span>Share Your Feedback</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="footer-contact">
                <h2 class="footer-heading">Get in touch</h2>
                <x-contact-links :social="false" />
                <ul class="footer-social-links" aria-label="Social media and messaging">
                    @foreach($site->socialLinks() as $link)
                        <li>
                            <a href="{{ $link['url'] }}">
                                <x-icon :name="$link['icon']" />
                                <span>{{ $link['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <section class="footer-coverage" aria-labelledby="footer-coverage-heading">
                <h2 class="footer-heading" id="footer-coverage-heading">Planned service area</h2>
                <x-service-area-map :site="$site" />
            </section>
        </div>
    </div>

    @if($site->showsOnHomepage('contact'))
        <section class="footer-callout" aria-labelledby="footer-callout-heading">
            <div class="wrap footer-callout-inner">
                <span class="footer-callout-icon"><x-icon name="heart-handshake" /></span>
                <div class="footer-callout-copy">
                    <h2 id="footer-callout-heading">{{ $copy['contact_title'] }}</h2>
                    <p>{{ $copy['contact_intro'] }}</p>
                </div>
                <a class="button button-light" href="{{ $copy['contact_url'] }}">{{ $copy['contact_button'] }}</a>
            </div>
        </section>
    @endif

    <div class="footer-base">
        <div class="wrap footer-bottom">
            <small>&copy; {{ now()->year }} Xander Care</small>
            <a href="#top">Back to top <x-icon name="chevron-up" /></a>
        </div>
    </div>
</footer>
