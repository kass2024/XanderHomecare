@extends('layouts.admin')
@section('title', 'Survey Links & QR Codes')

@section('body')
<header class="admin-title">
    <div><h1>Links and QR codes</h1><p>Share these links or print the QR codes for flyers, events, and outreach.</p></div>
    <button class="button button-outline" type="button" data-print hidden>Print QR codes</button>
</header>
@include('admin.surveys.nav')

<section class="admin-panel survey-admin-block survey-no-print">
    <div class="admin-panel-head"><div><h2>Create a campaign link</h2><p class="admin-panel-sub">Responses from this link are tagged with the campaign name.</p></div></div>
    <form class="admin-filters" method="post" action="{{ route('admin.surveys.campaign.store') }}">
        @csrf
        <label class="field"><span>Campaign name</span><input name="name" maxlength="80" required value="{{ old('name') }}" placeholder="e.g. Oakland senior center flyer"></label>
        <label class="field"><span>Opens</span>
            <select name="survey_id"><option value="">Community Survey page</option>
                @foreach ($surveys as $s)<option value="{{ $s->id }}">{{ $s->title }}</option>@endforeach
            </select></label>
        <button class="button button-primary" type="submit">Create link</button>
    </form>
</section>

<div class="survey-links">
    @foreach ($links as $id => $link)
        <article class="admin-panel survey-link">
            <img src="{{ App\Support\QrCode::dataUri($link['qr']) }}" width="180" height="180" alt="QR code for {{ $link['label'] }}">
            <div class="survey-link-body">
                <h2>{{ $link['label'] }}</h2>
                @if ($link['campaign'])
                    <p class="admin-panel-sub">{{ $link['campaign']->survey?->title ?? 'Community Survey page' }} · {{ $link['campaign']->responses_count }} {{ Str::plural('response', $link['campaign']->responses_count) }}</p>
                @endif
                <label class="field survey-no-print"><span class="sr-only">Link for {{ $link['label'] }}</span><input id="link-{{ $id }}" readonly value="{{ $link['url'] }}"></label>
                <div class="button-group survey-no-print">
                    <button class="button button-primary" type="button" data-copy="link-{{ $id }}" hidden>Copy link</button>
                    <a class="button button-outline" href="{{ route('admin.surveys.qr', [$id, 'png']) }}">PNG</a>
                    <a class="button button-outline" href="{{ route('admin.surveys.qr', [$id, 'svg']) }}">SVG</a>
                    @if ($link['campaign'])
                        <form method="post" action="{{ route('admin.surveys.campaign.destroy', $link['campaign']) }}">@csrf @method('DELETE')<button class="text-link" type="submit">Remove</button></form>
                    @endif
                </div>
            </div>
        </article>
    @endforeach
</div>
@endsection
