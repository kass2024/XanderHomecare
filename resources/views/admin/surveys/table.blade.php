<div class="admin-table-wrap">
    <table class="admin-table">
        <thead><tr><th scope="col">Response</th><th scope="col">Submitted (PT)</th><th scope="col">Location</th><th scope="col">Interest</th><th scope="col">Contact</th></tr></thead>
        <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td><a class="text-link" href="{{ route('admin.surveys.show', $r) }}">{{ $r->response_id }}</a><small>{{ $r->survey->audience }}@if($r->excluded) · Excluded @endif</small></td>
                    <td>{{ $r->localTime()->format('M j, Y g:i A') }}</td>
                    <td>{{ $r->county ?: '—' }}<small>{{ collect([$r->city, $r->zip])->filter()->implode(' ') }}</small></td>
                    <td>{{ $r->answer('interest') ?? '—' }}</td>
                    <td>@if ($r->isContactable())<span class="inquiry-status status-resolved">Contactable</span>@elseif ($r->consent_withdrawn_at)<span class="inquiry-status status-failed">Withdrawn</span>@else<span class="inquiry-status">Anonymous</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5">No survey responses match the current filters.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
