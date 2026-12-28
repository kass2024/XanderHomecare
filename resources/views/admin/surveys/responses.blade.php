@extends('layouts.admin')
@section('title', 'Survey Responses')

@section('body')
<header class="admin-title"><div><h1>Survey responses</h1><p>{{ $responses->total() }} {{ Str::plural('response', $responses->total()) }} found.</p></div></header>
@include('admin.surveys.nav')
@include('admin.surveys.filters', ['action' => route('admin.surveys.responses')])
<section class="admin-panel">
    @include('admin.surveys.table', ['rows' => $responses])
    @if ($responses->hasPages())<div class="admin-pagination">{{ $responses->links() }}</div>@endif
</section>
@endsection
