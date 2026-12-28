@props(['social' => true])

<ul class="contact-links">
    <li><a href="tel:{{ $site->telephone() }}"><x-icon name="phone" /> <span>{{ $site->setting('phone') }}</span></a></li>
    <li><a href="mailto:{{ $site->setting('email') }}"><x-icon name="mail" /> <span>{{ $site->setting('email') }}</span></a></li>
    @if($social)
        @foreach($site->socialLinks() as $link)
            <li><a href="{{ $link['url'] }}"><x-icon :name="$link['icon']" /> <span>{{ $link['label'] }}</span></a></li>
        @endforeach
    @endif
</ul>
