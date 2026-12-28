@extends('layouts.admin')
@section('title', 'Administrator account')

@section('body')
<header class="admin-title"><div><h1>Account</h1><p>{{ auth()->user()->email }}@if(auth()->user()->last_login_at) · Last sign-in {{ auth()->user()->last_login_at->format('M j, Y g:i A') }} UTC @endif</p></div></header>
<section class="admin-panel admin-account">
    <div class="admin-panel-head"><h2>Change password</h2></div>
    <form class="admin-fields" action="{{ route('admin.password') }}" method="post">
        @csrf
        @method('PATCH')
        <x-form-field name="current_password" label="Current password"><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></x-form-field>
        <x-form-field name="password" label="New password"><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><small>Use at least 8 characters.</small></x-form-field>
        <x-form-field name="password_confirmation" label="Confirm new password"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></x-form-field>
        <button class="button button-primary" type="submit">Change Password</button>
    </form>
</section>
@endsection
