@extends('layouts.admin')
@section('title', 'Edit planned services')

@section('body')
<header class="admin-title"><div><h1>Planned services</h1><p>Edit service information and choose which services appear on the homepage.</p></div></header>
<form class="admin-editor" method="post" action="{{ route('admin.services.update') }}">
    @csrf
    @method('PATCH')
    <div class="admin-service-grid">
        @foreach ($services as $slug => $service)
            <section class="admin-panel">
                <div class="admin-panel-head"><h2>{{ $service['title'] }}</h2></div>
                <div class="admin-fields">
                    <label class="field"><span>Service name</span><input name="services[{{ $slug }}][title]" maxlength="85" value="{{ old('services.'.$slug.'.title', $service['title']) }}" required></label>
                    <label class="field"><span>Description</span><textarea name="services[{{ $slug }}][description]" rows="3" maxlength="360" required>{{ old('services.'.$slug.'.description', $service['description']) }}</textarea></label>
                </div>
                <input type="hidden" name="services[{{ $slug }}][featured]" value="0">
                <label class="checkbox-label"><input name="services[{{ $slug }}][featured]" type="checkbox" value="1" @checked(old('services.'.$slug.'.featured', $service['featured']))> Feature on homepage</label>
            </section>
        @endforeach
    </div>
    <div class="admin-save"><button class="button button-primary" type="submit">Publish Services</button></div>
</form>
@endsection
