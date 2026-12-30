@extends('layouts.admin')
@section('title', 'Survey Audit Log')

@section('body')
<header class="admin-title"><div><h1>Audit log</h1><p>Who viewed, changed, exported, or deleted survey data.</p></div></header>
@include('admin.surveys.nav')
<section class="admin-panel">
    <x-export-buttons route-name="admin.surveys.audit.export" label="Export audit log" />
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">When (PT)</th><th scope="col">Administrator</th><th scope="col">Action</th><th scope="col">Details</th></tr></thead>
            <tbody>
                @forelse ($audits as $a)
                    <tr><td>{{ $a->created_at->copy()->setTimezone(config('surveys.timezone'))->format('M j, Y g:i A') }}</td><td>{{ $a->user?->email ?? '—' }}</td><td>{{ $a->action }}</td><td>{{ $a->detail }}</td></tr>
                @empty
                    <tr><td colspan="4">No activity recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($audits->hasPages())<div class="admin-pagination">{{ $audits->links() }}</div>@endif
</section>
@endsection
