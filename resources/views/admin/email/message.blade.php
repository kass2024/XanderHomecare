@extends('layouts.admin')
@section('title', 'Mailbox message')

@section('body')
<header class="admin-title">
    <div><a class="text-link" href="{{ route('admin.email.inbox') }}">Back to inbox</a><h1>{{ $message['subject'] }}</h1></div>
    @if ($message['reply_to'])
        <a class="button button-primary" href="{{ route('admin.email', ['to' => $message['reply_to'], 'subject' => \Illuminate\Support\Str::startsWith(strtolower($message['subject']), 're:') ? $message['subject'] : 'Re: '.$message['subject']]) }}#compose">Reply</a>
    @endif
</header>
<section class="admin-panel">
    <dl class="admin-details">
        <dt>From</dt><dd>{{ $message['from'] }}</dd>
        <dt>To</dt><dd>{{ $message['to'] }}</dd>
        <dt>Date</dt><dd>{{ $message['date']?->format('M j, Y g:i A T') ?? '—' }}</dd>
        @if ($customer)<dt>Customer</dt><dd><a class="text-link" href="{{ route('admin.people.show', ['customers', $customer]) }}">{{ $customer->name }}</a></dd>@endif
        @if ($worker)<dt>Worker</dt><dd><a class="text-link" href="{{ route('admin.people.show', ['workers', $worker]) }}">{{ $worker->name }}</a></dd>@endif
        @if ($inquiry)<dt>Inquiry</dt><dd><a class="text-link" href="{{ route('admin.inquiry', $inquiry) }}">{{ $inquiry->name }}</a></dd>@endif
    </dl>
    <p class="inquiry-message mail-body">{{ $message['body'] !== '' ? $message['body'] : 'This message has no readable text.' }}</p>
</section>
@endsection
