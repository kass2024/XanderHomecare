@extends('layouts.admin')
@section('title', 'Reset password')

@section('body')
<div class="admin-login-card admin-reset-card">
    <div class="admin-login-header">
        <span class="admin-login-badge"><x-icon name="lock-keyhole" /> Admin Portal</span>
        <h1>Reset password</h1>
        <p>Enter your administrator email and we will send you a reset link.</p>
    </div>
    @include('admin.feedback')
    <form class="admin-fields" action="{{ route('admin.password.email') }}" method="post">
        @csrf
        <x-form-field name="email" label="Email address"><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="254" required autofocus></x-form-field>
        <button class="button button-primary admin-login-submit" type="submit">Send Reset Link</button>
    </form>
    <div class="admin-login-footer"><a class="text-link" href="{{ route('admin.login') }}">Back to sign-in</a></div>
</div>
@endsection
