@extends('layouts.admin')
@section('title', 'Mailbox inbox')

@section('body')
<header class="admin-title">
    <div><h1>Mailbox inbox</h1><p>Latest messages received at {{ config('mail.from.address') }}.</p></div>
    <a class="button button-outline" href="{{ route('admin.email.inbox') }}">Refresh</a>
</header>
@include('admin.email.nav')

@if ($error)
    <div class="form-errors admin-feedback" role="alert">{{ $error }}</div>
@else
    <section class="admin-panel">
        <div class="admin-panel-head"><div><h2>Inbox</h2><p class="admin-panel-sub">{{ $inbox['total'] }} messages · {{ $inbox['unread'] }} unread</p></div></div>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th scope="col">From</th><th scope="col">Subject</th><th scope="col">Date</th></tr></thead>
                <tbody>
                    @forelse ($inbox['messages'] as $message)
                        <tr @class(['is-unread' => ! $message['seen']])>
                            <td>{{ $message['from'] }}</td>
                            <td><a class="text-link" href="{{ route('admin.email.message', $message['uid']) }}">{{ $message['subject'] }}</a></td>
                            <td>{{ $message['date']?->format('M j, Y g:i A') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">The inbox is empty.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endif
@endsection
