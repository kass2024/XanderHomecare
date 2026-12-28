@extends('layouts.admin')
@section('title', $item->exists ? 'Edit homepage item' : 'Add homepage item')

@section('body')
<header class="admin-title">
    <div><h1>{{ $item->exists ? 'Edit item' : 'Add item' }}</h1><p>{{ config('homepage.types.'.$type) }}</p></div>
    @if($item->exists)
        <a class="button button-outline" href="{{ route('admin.homepage.preview', [$type, $item]) }}">Preview on Homepage</a>
    @endif
</header>
@include('admin.homepage.navigation')

<form class="admin-editor" method="post" enctype="multipart/form-data"
    action="{{ $item->exists ? route('admin.homepage.save', [$type, $item]) : route('admin.homepage.store', $type) }}">
    @csrf
    @if($item->exists) @method('PATCH') @endif
    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Content</h2></div>
        <div class="admin-field-grid">
            <x-form-field name="title" :label="$type === 'faq' ? 'Question' : 'Title'" class="full-field">
                <input id="title" name="title" maxlength="150" value="{{ old('title', $item->title) }}" required>
            </x-form-field>
            @if(in_array($type, ['banner', 'update'], true))
                <x-form-field name="label" label="Category or label">
                    <input id="label" name="label" maxlength="50" value="{{ old('label', $item->label) }}">
                </x-form-field>
            @endif
            @if($type === 'update')
                <x-form-field name="event_date" label="Event date (optional)">
                    <input id="event_date" type="date" name="event_date" value="{{ old('event_date', $item->event_date?->format('Y-m-d')) }}">
                </x-form-field>
            @endif
            @unless($type === 'scene')
                <x-form-field name="summary" :label="$type === 'faq' ? 'Answer' : 'Description'" class="full-field">
                    <textarea id="summary" name="summary" rows="4" maxlength="650" @required($type === 'faq')>{{ old('summary', $item->summary) }}</textarea>
                </x-form-field>
            @endunless
            @if(in_array($type, ['banner', 'update', 'photo'], true))
                <x-form-field name="url" label="Link (optional)">
                    <input id="url" name="url" maxlength="500" value="{{ old('url', $item->url) }}" placeholder="/services or https://example.com">
                </x-form-field>
            @endif
            @if(in_array($type, ['banner', 'photo'], true))
                <x-form-field name="link_label" label="Button label">
                    <input id="link_label" name="link_label" maxlength="50" value="{{ old('link_label', $item->link_label) }}">
                </x-form-field>
            @endif
        </div>
    </section>

    @if(in_array($type, ['banner', 'update', 'photo', 'scene'], true))
        <section class="admin-panel">
            <div class="admin-panel-head"><h2>{{ $type === 'scene' ? 'Scene media' : 'Photo' }}</h2></div>
            <div class="admin-field-grid">
                <div class="home-admin-image">
                    @if($item->imageUrl())
                        <img src="{{ $item->imageUrl() }}" width="550" height="330" alt="{{ $item->image_alt }}">
                    @endif
                    <x-form-field name="image_upload" :label="$type === 'scene' ? 'Upload a scene cover photo' : 'Upload a photo'">
                        <input type="file" name="image_upload" id="image_upload" accept="image/jpeg,image/png,image/webp">
                        <small>JPG, PNG, or WebP up to 8 MB.</small>
                    </x-form-field>
                </div>
                <x-form-field name="image_alt" label="Photo description">
                    <input name="image_alt" id="image_alt" maxlength="180" value="{{ old('image_alt', $item->image_alt) }}">
                </x-form-field>
                @if($type === 'scene')
                    <div class="home-admin-image">
                        @if($item->videoUrl())
                            <video controls playsinline muted preload="none" src="{{ $item->videoUrl() }}" @if($item->imageUrl()) poster="{{ $item->imageUrl() }}" @endif aria-label="{{ $item->title }}"></video>
                        @endif
                        <x-form-field name="video_upload" label="Upload a video clip">
                            <input type="file" id="video_upload" name="video_upload" accept="video/mp4,.mp4">
                            <small>MP4 up to 24 MB. Clips play muted on the homepage.</small>
                        </x-form-field>
                    </div>
                    <x-form-field name="seconds" label="Seconds to play">
                        <input type="number" id="seconds" name="seconds" min="3" max="25" value="{{ old('seconds', $item->seconds ?? 6) }}" required>
                    </x-form-field>
                @endif
            </div>
        </section>
    @endif

    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Publishing</h2></div>
        <div class="admin-field-grid">
            <x-form-field name="position" label="Position">
                <input type="number" id="position" name="position" min="1" max="999" value="{{ old('position', $item->position) }}" required>
                <small>Lower positions appear first.</small>
            </x-form-field>
            <div>
                <input type="hidden" name="published" value="0">
                <label class="checkbox-label"><input type="checkbox" name="published" value="1" @checked(old('published', $item->published))> Publish this item</label>
            </div>
            @foreach(['publish_from' => 'Publish from', 'publish_until' => 'Publish until'] as $key => $label)
                <x-form-field :name="$key" :label="$label">
                    <input type="datetime-local" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $item->{$key}?->copy()->timezone(config('homepage.timezone'))->format('Y-m-d\TH:i')) }}">
                    <small>Optional, Pacific Time.</small>
                </x-form-field>
            @endforeach
        </div>
    </section>
    <div class="admin-save"><button class="button button-primary" type="submit">Save Item</button></div>
</form>
@if($item->exists)
    <details class="admin-panel home-remove">
        <summary>Remove item</summary>
        <form method="post" action="{{ route('admin.homepage.delete', [$type, $item]) }}">
            @csrf
            @method('DELETE')
            <p>This removes “{{ $item->title }}” from the homepage and its editor.</p>
            <button class="button button-outline" type="submit">Remove Item</button>
        </form>
    </details>
@endif
@endsection
