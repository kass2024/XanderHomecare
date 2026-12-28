@extends('layouts.admin')
@section('title', config('homepage.types.'.$type))

@section('body')
<header class="admin-title">
    <div><h1>{{ config('homepage.types.'.$type) }}</h1><p>Manage placement, visibility, and publishing dates for these homepage items.</p></div>
    <a class="button button-primary" href="{{ route('admin.homepage.new', $type) }}">Add Item</a>
</header>
@include('admin.homepage.navigation')

<div class="admin-panel">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Item</th><th scope="col">Position</th><th scope="col">Status</th><th scope="col">Preview</th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td><a class="text-link" href="{{ route('admin.homepage.edit', [$type, $item]) }}">{{ $item->title }}</a>
                            @if($item->event_date)<small>{{ $item->event_date->format('M j, Y') }}</small>@endif
                        </td>
                        <td>{{ $item->position }}</td><td>{{ $item->publicationStatus() }}</td>
                        <td><a class="text-link" href="{{ route('admin.homepage.preview', [$type, $item]) }}">View <span class="sr-only">{{ $item->title }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="4">No items in this section yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())<div class="admin-pagination">{{ $items->links() }}</div>@endif
</div>
@endsection
