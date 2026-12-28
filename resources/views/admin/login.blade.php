@extends('layouts.admin')
@section('title', 'Administrator sign-in')

@section('body')
<div class="admin-login-shell">
    <section class="admin-login-brand">
        <a class="admin-login-logo" href="{{ route('home') }}"><x-brand-logo /></a>
        <p class="admin-login-eyebrow">Smart Operations Console</p>
        <h2>Manage Xander Care with clarity.</h2>
        <p class="admin-login-lead">Monitor customers, workers, inquiries, and email, and keep your website current from one secure workspace.</p>
        <ul class="admin-login-highlights">
            <li><x-icon name="users" /><span>Customer and worker records in one place</span></li>
            <li><x-icon name="mail" /><span>Shared inbox and email history</span></li>
            <li><x-icon name="image" /><span>Homepage, services, and contact publishing</span></li>
        </ul>
    </section>

    <div class="admin-login-card">
        <div class="admin-login-header">
            <span class="admin-login-badge"><x-icon name="lock-keyhole" /> Admin Portal</span>
            <h1>Administrator sign-in</h1>
            <p>Sign in with your Xander Care administrator credentials.</p>
        </div>

        @include('admin.feedback')

        <form class="admin-fields" action="{{ route('admin.authenticate') }}" method="post">
            @csrf
            <x-form-field name="email" label="Email address">
                <input name="email" id="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="hello@xanderhomecare.com" maxlength="254" required autofocus>
            </x-form-field>

            <div x-data="passwordToggle">
                <x-form-field name="password" label="Password">
                    <div class="admin-password-wrap">
                        <input x-ref="input" name="password" id="password" type="password" autocomplete="current-password" required maxlength="255">
                        <button type="button" class="admin-password-toggle" @click="toggle" x-text="buttonLabel">Show</button>
                    </div>
                </x-form-field>
            </div>

            <div class="admin-login-options">
                <label class="checkbox-label"><input type="checkbox" name="remember" value="1"><span>Keep me signed in</span></label>
                <a class="text-link" href="{{ route('admin.password.forgot') }}">Forgot password?</a>
            </div>

            <button class="button button-primary admin-login-submit" type="submit">Sign In to Dashboard</button>
        </form>

        <div class="admin-login-footer">
            <a class="text-link" href="{{ route('home') }}">Return to public website</a>
        </div>
    </div>
</div>
@endsection
