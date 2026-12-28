<section class="homepage-updates" aria-labelledby="home-updates-title" data-home-updates @if($preview) data-preview @endif>
    <div class="wrap home-updates-inner">
        <div class="home-updates-heading">
            <span class="home-updates-icon"><x-icon name="calendar-days" /></span>
            <h2 id="home-updates-title">{{ $copy['updates_title'] }}</h2>
        </div>
        <ul class="home-updates-track" data-updates-track tabindex="0" aria-labelledby="home-updates-title">
            @foreach($updates as $update)
                @php($href = $update->url ?: ($update->publicationStatus() === 'Published' ? route('updates.show', $update) : null))
                <li>
                    @if($href)<a class="home-update-card" href="{{ $href }}">@else<div class="home-update-card">@endif
                        <span class="home-update-image">
                            @php($thumbnail = $update->imageUrl(176))
                            @if($thumbnail)
                                <img src="{{ $thumbnail }}" alt="{{ $update->image_alt }}" width="160" height="120" decoding="async" fetchpriority="low">
                            @else
                                <x-icon name="calendar-days" />
                            @endif
                        </span>
                        <span class="home-update-copy">
                            @if($update->label || $update->event_date)
                                <small>
                                    {{ $update->label ?: 'Event' }}
                                    @if($update->event_date)
                                        <span aria-hidden="true">·</span>
                                        <time datetime="{{ $update->event_date->toDateString() }}">{{ $update->event_date->format('M j, Y') }}</time>
                                    @endif
                                </small>
                            @endif
                            <strong>{{ $update->title }}</strong>
                        </span>
                    @if($href)</a>@else</div>@endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
