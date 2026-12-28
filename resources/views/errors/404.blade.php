@extends('layouts.site')
@section('title', 'Page unavailable')

@section('content')
<x-page-hero eyebrow="Page unavailable" title="We couldn’t find that page.">
    Return to the homepage to find planned services and ways to get in touch.
</x-page-hero>
<div class="section wrap"><a class="button button-primary" href="{{ route('home') }}">Back to Home</a></div>
@endsection
