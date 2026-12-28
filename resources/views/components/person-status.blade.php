@props(['person'])
@php($tone = match ($person->status) {
    'active' => 'resolved',
    'lead', 'applicant' => 'new',
    'consultation', 'onboarding', 'paused', 'on_leave' => 'in_progress',
    default => 'inactive',
})
<span class="inquiry-status status-{{ $tone }}">{{ $person::STATUSES[$person->status] ?? $person->status }}</span>
