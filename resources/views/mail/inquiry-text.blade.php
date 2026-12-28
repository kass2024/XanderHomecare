New Xander Care inquiry

Name: {!! $inquiry->name !!}
Email: {!! $inquiry->email !!}
@if ($inquiry->phone)
Phone: {!! $inquiry->phone !!}
@endif
City or ZIP code: {!! $inquiry->location !!}
Inquiry type: {!! config('care.inquiry_types')[$inquiry->inquiry_type] !!}
@if ($titles = $inquiry->serviceTitles($site))
Planned services: {!! implode(', ', $titles) !!}
@endif
Launch update consent: {{ $inquiry->launch_updates_at ? 'Yes' : 'No' }}

{!! $inquiry->message !!}

Open in the admin dashboard: {!! route('admin.inquiry', $inquiry) !!}
