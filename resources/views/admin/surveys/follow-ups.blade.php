@extends('layouts.admin')
@section('title', 'Survey Follow-ups')

@section('body')
<header class="admin-title"><div><h1>Follow-up tracker</h1><p>Respondents who agreed to be contacted and provided an email or phone number. Recheck consent before reaching out.</p></div></header>
@include('admin.surveys.nav')
@include('admin.surveys.filters', ['action' => route('admin.surveys.follow-ups'), 'exportFollowups' => true])
<section class="admin-panel">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Response</th><th scope="col">Contact</th><th scope="col">Owner</th><th scope="col">Due</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($rows as $r)
                    @php($flag = $r->followUpFlag())
                    <tr>
                        <td><a class="text-link" href="{{ route('admin.surveys.show', $r) }}">{{ $r->response_id }}</a><small>{{ $r->survey->audience }} · {{ $r->county }}</small></td>
                        <td>{{ $r->name ?: '—' }}<small>{{ collect([$r->email, $r->phone])->filter()->implode(' · ') }}</small></td>
                        <td>{{ $r->follow_up_owner ?: '—' }}</td>
                        <td>{{ $r->follow_up_due?->format('M j, Y') ?? '—' }}</td>
                        <td>{{ $r->follow_up_status ?: '—' }}</td>
                        <td><span @class(['inquiry-status', 'status-failed' => in_array($flag, ['Overdue', 'Do not contact']), 'status-in_progress' => $flag === 'Assign owner/date/status', 'status-resolved' => in_array($flag, ['Open', 'Closed'])])>{{ $flag }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No contactable respondents yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
