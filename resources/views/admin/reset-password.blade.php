@extends('layouts.admin')
@section('title', 'Choose a new password')

@section('body')
<div class="admin-login-card admin-reset-card">
    <div class="admin-login-header">
        <span class="admin-login-badge"><x-icon name="lock-keyhole" /> Admin Portal</span>
        <h1>Choose a new password</h1>
    </div>
    @include('admin.feedback')
    <form class="admin-fields" action="{{ route('admin.password.update') }}" method="post">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form-field name="email" label="Email address"><input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" maxlength="254" required></x-form-field>
        <x-form-field name="password" label="New password"><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></x-form-field>
        <x-form-field name="password_confirmation" label="Confirm new password"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></x-form-field>
        <button class="button button-primary admin-login-submit" type="submit">Save Password</button>
    </form>
    <div class="admin-login-footer"><a class="text-link" href="{{ route('admin.login') }}">Back to sign-in</a></div>
</div>
@endsection
