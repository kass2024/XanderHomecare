@extends('layouts.admin')
@section('title', 'View inquiry')

@section('body')
<header class="admin-title">
    <div><a class="text-link" href="{{ route('admin.inquiries') }}">Back to inquiries</a><h1>{{ $inquiry->name }}</h1><p>Received {{ $inquiry->created_at->format('M j, Y') }}</p></div>
    <x-inquiry-status :status="$inquiry->status" />
</header>
<div class="admin-overview-grid">
    <div class="admin-stack">
    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Message</h2><a class="button button-outline" href="#reply">Reply by Email</a></div>
        <dl class="admin-details">
            @if ($inquiry->customer)<dt>Customer</dt><dd><a class="text-link" href="{{ route('admin.people.show', ['customers', $inquiry->customer]) }}">View customer record</a></dd>@endif
            @if ($inquiry->worker)<dt>Worker</dt><dd><a class="text-link" href="{{ route('admin.people.show', ['workers', $inquiry->worker]) }}">View worker record</a></dd>@endif
            <dt>Email</dt><dd>{{ $inquiry->email }}</dd>
            <dt>Phone</dt><dd>{{ $inquiry->phone ?: '—' }}</dd>
            <dt>City or ZIP</dt><dd>{{ $inquiry->location }}</dd>
            <dt>Inquiry type</dt><dd>{{ config('care.inquiry_types')[$inquiry->inquiry_type] ?? $inquiry->inquiry_type }}</dd>
            @if ($service)<dt>Planned services</dt><dd>{{ $service }}</dd>@endif
            <dt>Launch updates</dt><dd>{{ $inquiry->launch_updates_at ? 'Opted in' : 'No opt-in' }}</dd>
        </dl>
        <p class="inquiry-message">{{ $inquiry->message }}</p>
    </section>
    <section class="admin-panel" id="reply">
        <div class="admin-panel-head">
            <div><h2>Email {{ $inquiry->name }}</h2><p class="admin-panel-sub">Sent from {{ config('mail.from.address') }} to {{ $inquiry->email }}.</p></div>
        </div>
        <form class="admin-fields" action="{{ route('admin.inquiry.reply', $inquiry) }}" method="post">
            @csrf
            <x-form-field name="subject" label="Subject" :required="true"><input id="subject" name="subject" maxlength="150" required value="{{ old('subject', 'Re: Your inquiry to Xander Care') }}"></x-form-field>
            <x-form-field name="body" label="Message" :required="true"><textarea id="body" name="body" rows="6" minlength="2" maxlength="5000" required>{{ old('body') }}</textarea><small>A greeting and the Xander Care signature are added automatically.</small></x-form-field>
            <button class="button button-primary" type="submit">Send Reply</button>
        </form>
        @if ($emails->isNotEmpty())
            <div class="email-history">
                @foreach ($emails as $email)
                    <article class="email-entry">
                        <div class="email-entry-head"><strong>{{ $email->subject }}</strong><x-email-status :message="$email" /></div>
                        <small>{{ App\Models\EmailMessage::KINDS[$email->kind] ?? $email->kind }} · to {{ $email->recipient }} · {{ $email->created_at->format('M j, Y g:i A') }} UTC @if($email->user) · by {{ $email->user->email }} @endif</small>
                        @if ($email->body)<p>{{ $email->body }}</p>@endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>
    </div>
    <section class="admin-panel">
        <div class="admin-panel-head"><h2>Follow-up</h2></div>
        <form class="admin-fields" action="{{ route('admin.inquiry.update', $inquiry) }}" method="post">
            @csrf
            @method('PATCH')
            <x-form-field name="status" label="Status">
                <select id="status" name="status" required>
                    @foreach (App\Models\Inquiry::STATUSES as $value => $label)<option value="{{ $value }}" @selected(old('status', $inquiry->status) === $value)>{{ $label }}</option>@endforeach
                </select>
            </x-form-field>
            <x-form-field name="internal_note" label="Internal note"><textarea id="internal_note" name="internal_note" rows="5" maxlength="2000">{{ old('internal_note', $inquiry->internal_note) }}</textarea><small>Visible to administrators.</small></x-form-field>
            <button class="button button-primary" type="submit">Save Follow-up</button>
        </form>
    </section>
</div>
@endsection
