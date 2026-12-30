@extends('layouts.admin')
@section('title', $meta['title'])

@section('body')
<header class="admin-title">
    <div><h1>{{ $meta['title'] }}</h1><p>{{ $meta['intro'] }}</p></div>
    <a class="button button-primary" href="{{ route('admin.people.create', $kind) }}">Add {{ $meta['single'] }}</a>
</header>

<nav class="admin-status-tabs" aria-label="Filter by status">
    <a href="{{ route('admin.people', $kind) }}" @if(empty($filters['status']) && empty($filters['view'])) aria-current="page" @endif>All <span>{{ $total }}</span></a>
    @foreach ($statuses as $value => $label)
        <a href="{{ route('admin.people', [$kind, 'status' => $value]) }}" @if(($filters['status'] ?? '') === $value) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$value] ?? 0 }}</span></a>
    @endforeach
    @if ($kind === 'customers')
        <a href="{{ route('admin.people', [$kind, 'view' => 'due']) }}" @if(($filters['view'] ?? '') === 'due') aria-current="page" @endif>Follow-up due</a>
        <a href="{{ route('admin.people', [$kind, 'view' => 'unassigned']) }}" @if(($filters['view'] ?? '') === 'unassigned') aria-current="page" @endif>Needs a worker</a>
    @endif
</nav>

<div class="admin-panel">
    <form class="admin-filters" action="{{ route('admin.people', $kind) }}" method="get">
        @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        @if (! empty($filters['view']))<input type="hidden" name="view" value="{{ $filters['view'] }}">@endif
        <label class="field"><span>Search</span><input name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Name, email, phone, or location"></label>
        <button class="button button-primary" type="submit">Search</button>
        <a class="text-link" href="{{ route('admin.people', $kind) }}">Clear</a>
    </form>
    <x-export-buttons route-name="admin.people.export" :route-params="['kind' => $kind]" :filters="$filters" :label="'Export '.strtolower($meta['title'])" />
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th scope="col">Name</th><th scope="col">Phone</th><th scope="col">Location</th>
                @if ($kind === 'customers')<th scope="col">Worker</th><th scope="col">Follow-up</th>
                @else<th scope="col">Role</th><th scope="col">Customers</th>@endif
                <th scope="col">Status</th>
            </tr></thead>
            <tbody>
                @forelse ($people as $person)
                    <tr>
                        <td><a class="text-link" href="{{ route('admin.people.show', [$kind, $person]) }}">{{ $person->name }}</a><small>{{ $person->email }}</small></td>
                        <td>{{ $person->phone ?: '—' }}</td>
                        <td>{{ $person->location ?: '—' }}</td>
                        @if ($kind === 'customers')
                            <td>@if ($person->worker)<a class="text-link" href="{{ route('admin.people.show', ['workers', $person->worker]) }}">{{ $person->worker->name }}</a>@else — @endif</td>
                            <td>@if ($person->follow_up_on)<span @class(['inquiry-status status-failed' => $person->followUpDue()])>{{ $person->follow_up_on->format('M j, Y') }}</span>@else — @endif</td>
                        @else
                            <td>{{ App\Models\Worker::ROLES[$person->role] ?? $person->role }}</td>
                            <td>{{ $person->customers_count }}</td>
                        @endif
                        <td><x-person-status :person="$person" /></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No {{ strtolower($meta['title']) }} match the current filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($people->hasPages())
        <div class="admin-pagination">{{ $people->links() }}</div>
    @endif
</div>
@endsection
