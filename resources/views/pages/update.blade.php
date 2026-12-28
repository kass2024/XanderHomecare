@extends('layouts.site')
@section('title', $update->title)

@section('content')
<x-page-hero :eyebrow="$update->label ?: 'News & events'" :title="$update->title">
    @if($update->event_date)
        <time datetime="{{ $update->event_date->toDateString() }}">{{ $update->event_date->format('F j, Y') }}</time>
    @endif
</x-page-hero>
<section class="section">
    <div class="wrap prose-block">
        @if($update->summary)<p class="update-description">{{ $update->summary }}</p>@endif
        <a class="button button-outline" href="{{ route('home') }}#home-updates-title">Back to News &amp; Events</a>
    </div>
</section>
@endsection
