@extends('layouts.admin')
@section('title', 'Inquiry inbox')

@section('body')
<header class="admin-title">
    <div>
        <h1>Inquiries</h1>
        <p>Review and follow up on messages from the contact form.</p>
    </div>
</header>

<nav class="admin-status-tabs" aria-label="Filter inquiries by status">
    <a href="{{ route('admin.inquiries', array_filter(['search' => $filters['search'] ?? null, 'type' => $filters['type'] ?? null])) }}" @if(empty($filters['status'])) aria-current="page" @endif>
        All <span>{{ $totalInquiries }}</span>
    </a>
    @foreach (App\Models\Inquiry::STATUSES as $value => $label)
        <a href="{{ route('admin.inquiries', array_filter(['status' => $value, 'search' => $filters['search'] ?? null, 'type' => $filters['type'] ?? null])) }}" @if(($filters['status'] ?? '') === $value) aria-current="page" @endif>
            {{ $label }} <span>{{ $statusCounts[$value] ?? 0 }}</span>
        </a>
    @endforeach
</nav>

<div class="admin-panel">
    <form class="admin-filters" action="{{ route('admin.inquiries') }}" method="get">
        <label class="field"><span>Search</span><input name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Name, email, or location"></label>
        <label class="field"><span>Status</span><select name="status"><option value="">All statuses</option>
            @foreach (App\Models\Inquiry::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select></label>
        <label class="field"><span>Inquiry type</span><select name="type"><option value="">All types</option>
            @foreach (config('care.inquiry_types') as $value => $label)
                <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select></label>
        <button class="button button-primary" type="submit">Filter</button>
        <a class="text-link" href="{{ route('admin.inquiries') }}">Clear</a>
    </form>
    <x-export-buttons route-name="admin.inquiries.export" :filters="$filters" label="Export inquiries" />
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Sender</th><th scope="col">Type</th><th scope="col">Location</th><th scope="col">Received</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($inquiries as $inquiry)
                    <tr><td><a class="text-link" href="{{ route('admin.inquiry', $inquiry) }}">{{ $inquiry->name }}</a><small>{{ $inquiry->email }}</small></td>
                        <td>{{ config('care.inquiry_types')[$inquiry->inquiry_type] ?? $inquiry->inquiry_type }}</td><td>{{ $inquiry->location }}</td>
                        <td>{{ $inquiry->created_at->format('M j, Y') }}</td><td><x-inquiry-status :status="$inquiry->status" /></td></tr>
                @empty
                    <tr><td colspan="5">No inquiries match the current filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($inquiries->hasPages())
        <div class="admin-pagination">{{ $inquiries->links() }}</div>
    @endif
</div>
@endsection
