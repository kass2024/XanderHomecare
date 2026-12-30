@extends('layouts.admin')
@section('title', 'Email')

@section('body')
<header class="admin-title">
    <div><h1>Email</h1><p>All customer communication is sent from {{ $from['address'] }}.</p></div>
    <form action="{{ route('admin.email.test') }}" method="post">
        @csrf
        <button class="button button-outline" type="submit">Test connection</button>
    </form>
</header>
@include('admin.email.nav')

<div class="admin-overview-grid">
    <section class="admin-panel" id="compose">
        <div class="admin-panel-head"><div><h2>Write to a customer</h2><p class="admin-panel-sub">From {{ $from['name'] }} &lt;{{ $from['address'] }}&gt;</p></div></div>
        <form class="admin-fields" action="{{ route('admin.email.send') }}" method="post">
            @csrf
            <x-form-field name="recipient" label="To" :required="true"><input id="recipient" name="recipient" type="email" maxlength="254" required value="{{ old('recipient', $to) }}"></x-form-field>
            <x-form-field name="subject" label="Subject" :required="true"><input id="subject" name="subject" maxlength="150" required value="{{ old('subject', $subject) }}"></x-form-field>
            <x-form-field name="body" label="Message" :required="true"><textarea id="body" name="body" rows="8" minlength="2" maxlength="5000" required>{{ old('body') }}</textarea><small>A greeting and the Xander Care signature are added automatically.</small></x-form-field>
            <button class="button button-primary" type="submit" @disabled(! $enabled)>Send Email</button>
        </form>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head">
            <h2>Mail settings</h2>
            <span class="inquiry-status {{ $enabled ? 'status-resolved' : 'status-failed' }}">{{ $enabled ? 'Active' : 'Not configured' }}</span>
        </div>
        <div class="mail-servers">
            <div>
                <h3>Account</h3>
                <dl class="admin-details">
                    <dt>Username</dt><dd>{{ $smtp['username'] }}</dd>
                    <dt>Password</dt><dd>{{ $hasPassword ? 'Stored securely on the server' : 'Missing' }}</dd>
                </dl>
            </div>
            <div>
                <h3>Outgoing (SMTP)</h3>
                <dl class="admin-details">
                    <dt>Server</dt><dd>{{ $smtp['host'] }}</dd>
                    <dt>Port</dt><dd>{{ $smtp['port'] }}</dd>
                    <dt>Encryption</dt><dd>{{ $smtp['scheme'] === 'smtps' ? 'SSL/TLS' : 'STARTTLS' }}</dd>
                </dl>
            </div>
            @foreach (['imap' => 'Incoming (IMAP)', 'pop3' => 'Alternative incoming (POP3)'] as $key => $label)
                <div>
                    <h3>{{ $label }}</h3>
                    <dl class="admin-details">
                        <dt>Server</dt><dd>{{ $incoming[$key]['host'] }}</dd>
                        <dt>Port</dt><dd>{{ $incoming[$key]['port'] }}</dd>
                        <dt>Encryption</dt><dd>{{ $incoming[$key]['encryption'] }}</dd>
                    </dl>
                </div>
            @endforeach
        </div>
    </section>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div><h2>Sent email</h2><p class="admin-panel-sub">{{ $sentCount }} sent · {{ $failedCount }} failed</p></div>
    </div>
    <form class="admin-filters" action="{{ route('admin.email') }}" method="get">
        <label class="field"><span>Search</span><input name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Recipient or subject"></label>
        <label class="field"><span>Type</span><select name="kind"><option value="">All types</option>
            @foreach (App\Models\EmailMessage::KINDS as $value => $label)<option value="{{ $value }}" @selected(($filters['kind'] ?? '') === $value)>{{ $label }}</option>@endforeach
        </select></label>
        <label class="field"><span>Status</span><select name="status"><option value="">All statuses</option>
            <option value="sent" @selected(($filters['status'] ?? '') === 'sent')>Sent</option>
            <option value="failed" @selected(($filters['status'] ?? '') === 'failed')>Failed</option>
        </select></label>
        <button class="button button-primary" type="submit">Filter</button>
        <a class="text-link" href="{{ route('admin.email') }}">Clear</a>
    </form>
    <x-export-buttons route-name="admin.email.export" :filters="$filters" label="Export sent email" />
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Subject</th><th scope="col">Recipient</th><th scope="col">Type</th><th scope="col">Date</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td>
                            @if ($message->inquiry)
                                <a class="text-link" href="{{ route('admin.inquiry', $message->inquiry) }}#reply">{{ $message->subject }}</a>
                            @else
                                {{ $message->subject }}
                            @endif
                            @if ($message->user)<small>by {{ $message->user->email }}</small>@endif
                        </td>
                        <td>{{ $message->recipient }}</td>
                        <td>{{ App\Models\EmailMessage::KINDS[$message->kind] ?? $message->kind }}</td>
                        <td>{{ $message->created_at->format('M j, Y g:i A') }}</td>
                        <td><x-email-status :message="$message" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ array_filter($filters) ? 'No emails match the current filters.' : 'No emails have been sent yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($messages->hasPages())
        <div class="admin-pagination">{{ $messages->links() }}</div>
    @endif
</section>
@endsection
