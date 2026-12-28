@props(['status'])
<span class="inquiry-status status-{{ $status }}">{{ App\Models\Inquiry::STATUSES[$status] ?? $status }}</span>
