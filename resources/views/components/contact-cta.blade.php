@props(['title' => 'Let’s start with a conversation.', 'type' => null, 'button' => 'Get in Touch'])
<section class="section cta-section">
    <div class="wrap cta-inner">
        <div>
            <h2>{{ $title }}</h2>
            <p>{{ $slot }}</p>
        </div>
        <a class="button button-light" href="{{ route('contact', $type ? ['type' => $type] : []) }}">{{ $button }}</a>
    </div>
</section>
