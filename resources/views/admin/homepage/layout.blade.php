@extends('layouts.admin')
@section('title', 'Homepage editor')

@section('body')
<header class="admin-title">
    <div><h1>Homepage</h1><p>Edit page copy, buttons, photos, and section visibility.</p></div>
    <div class="button-group">
        <a class="button button-outline" href="{{ route('admin.website') }}#homepage-settings">Hero Headline & Video</a>
        <a class="button button-primary" href="{{ route('home') }}">View Homepage</a>
    </div>
</header>
@include('admin.homepage.navigation')

<form class="admin-editor" action="{{ route('admin.homepage.update') }}" method="post" enctype="multipart/form-data">
    @csrf
    @method('PATCH')
    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Visible sections</h2></div>
        <div class="home-section-toggles">
            @foreach($sections as $key => $label)
                <label class="checkbox-label"><input type="hidden" name="sections[{{ $key }}]" value="0"><input type="checkbox" name="sections[{{ $key }}]" value="1" @checked(old('sections.'.$key, $site->showsOnHomepage($key)))>{{ $label }}</label>
            @endforeach
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Homepage photos</h2></div>
        <div class="admin-field-grid">
            @foreach(['poster' => 'Hero cover photo', 'approach' => 'Our approach photo'] as $field => $label)
                @php($fallback = $field === 'poster' ? 'images/care-companionship-poster.webp' : 'images/home-care-small.webp')
                <div class="home-admin-image">
                    <img src="{{ $site->homepagePhoto($field, asset($fallback)) }}" alt="" width="550" height="330" loading="lazy">
                    <x-form-field :name="$field" :label="$label">
                        <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/jpeg,image/png,image/webp">
                    </x-form-field>
                    @if($site->homepagePhoto($field))
                        <label class="checkbox-label"><input type="checkbox" name="restore_{{ $field }}" value="1">Restore bundled photo</label>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    @foreach($groups as $title => $fields)
        <details class="admin-panel home-copy-group" @if($loop->first || collect(array_keys($fields))->contains(fn ($key) => $errors->has('copy.'.$key))) open @endif>
            <summary><h2>{{ $title }}</h2><x-icon name="chevron-down" /></summary>
            <div class="admin-field-grid">
                @foreach($fields as $key => [$label])
                    @php($long = str_ends_with($key, '_intro') || $key === 'coverage_places')
                    @php($link = str_ends_with($key, '_url'))
                    <label @class(['field', 'full-field' => $long])>
                        <span>{{ $label }}</span>
                        @if($long)
                            <textarea name="copy[{{ $key }}]" rows="3" maxlength="650" required>{{ old('copy.'.$key, $copy[$key]) }}</textarea>
                        @else
                            <input name="copy[{{ $key }}]" value="{{ old('copy.'.$key, $copy[$key]) }}" maxlength="{{ $link ? 500 : 180 }}" required>
                        @endif
                        @error('copy.'.$key)<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                @endforeach
            </div>
        </details>
    @endforeach
    <div class="admin-save"><button class="button button-primary" type="submit">Publish Homepage Layout</button></div>
</form>
@endsection
