@extends('layouts.admin')
@section('title', $person->exists ? $person->name : 'Add '.$meta['single'])

@section('body')
<header class="admin-title">
    <div>
        <a class="text-link" href="{{ route('admin.people', $kind) }}">Back to {{ strtolower($meta['title']) }}</a>
        <h1>{{ $person->exists ? $person->name : 'Add '.$meta['single'] }}</h1>
        @if ($person->exists)<p>Added {{ $person->created_at->format('M j, Y') }}</p>@endif
    </div>
    @if ($person->exists)<x-person-status :person="$person" />@endif
</header>

<div @class(['admin-overview-grid' => $person->exists])>
    <div class="admin-stack">
        <section class="admin-panel">
            <div class="admin-panel-head"><h2>Details</h2></div>
            <form class="admin-fields" method="post" action="{{ $person->exists ? route('admin.people.update', [$kind, $person]) : route('admin.people.store', $kind) }}">
                @csrf
                @if ($person->exists) @method('PATCH') @endif
                <div class="admin-field-grid">
                    <x-form-field name="name" label="Full name" :required="true"><input id="name" name="name" maxlength="120" required value="{{ old('name', $person->name) }}"></x-form-field>
                    <x-form-field name="email" label="Email" :required="true"><input id="email" name="email" type="email" maxlength="254" required value="{{ old('email', $person->email) }}"></x-form-field>
                    <x-form-field name="phone" label="Phone"><input id="phone" name="phone" type="tel" maxlength="32" value="{{ old('phone', $person->phone) }}"></x-form-field>
                    <x-form-field name="location" label="City or ZIP code"><input id="location" name="location" maxlength="100" value="{{ old('location', $person->location) }}"></x-form-field>
                    <x-form-field name="status" label="Status" :required="true">
                        <select id="status" name="status" required>
                            @foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $person->status) === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </x-form-field>
                    @if ($kind === 'customers')
                        <x-form-field name="worker_id" label="Assigned worker">
                            <select id="worker_id" name="worker_id"><option value="">Unassigned</option>
                                @foreach ($workers as $worker)<option value="{{ $worker->id }}" @selected((string) old('worker_id', $person->worker_id) === (string) $worker->id)>{{ $worker->name }}</option>@endforeach
                            </select>
                            <small>Active, onboarding, and on-leave workers can be assigned.</small>
                        </x-form-field>
                        <x-form-field name="follow_up_on" label="Next follow-up"><input id="follow_up_on" name="follow_up_on" type="date" value="{{ old('follow_up_on', $person->follow_up_on?->format('Y-m-d')) }}"></x-form-field>
                        <input type="hidden" name="services_submitted" value="1">
                        <x-service-picker class="full-field" label="Services" :compact="true" :services="$services" :selected="old('services_submitted') ? old('services', []) : $person->serviceSlugs()" />
                    @else
                        <x-form-field name="role" label="Role" :required="true">
                            <select id="role" name="role" required>
                                @foreach (App\Models\Worker::ROLES as $value => $label)<option value="{{ $value }}" @selected(old('role', $person->role) === $value)>{{ $label }}</option>@endforeach
                            </select>
                        </x-form-field>
                        <x-form-field name="availability" label="Availability"><input id="availability" name="availability" maxlength="120" placeholder="e.g. Weekdays, mornings" value="{{ old('availability', $person->availability) }}"></x-form-field>
                        <x-form-field name="start_date" label="Start date"><input id="start_date" name="start_date" type="date" value="{{ old('start_date', $person->start_date?->format('Y-m-d')) }}"></x-form-field>
                    @endif
                </div>
                <x-form-field name="notes" label="Internal notes"><textarea id="notes" name="notes" rows="4" maxlength="5000">{{ old('notes', $person->notes) }}</textarea><small>Visible to administrators.</small></x-form-field>
                <button class="button button-primary" type="submit">Save {{ $meta['single'] }}</button>
            </form>
        </section>

        @if ($person->exists)
            <section class="admin-panel" id="email-person">
                <div class="admin-panel-head"><div><h2>Email</h2><p class="admin-panel-sub">Sent from {{ config('mail.from.address') }} to {{ $person->email }}.</p></div></div>
                <form class="admin-fields" method="post" action="{{ route('admin.people.email', [$kind, $person]) }}">
                    @csrf
                    <x-form-field name="subject" label="Subject" :required="true"><input id="subject" name="subject" maxlength="150" required value="{{ old('subject') }}"></x-form-field>
                    <x-form-field name="body" label="Message" :required="true"><textarea id="body" name="body" rows="5" minlength="2" maxlength="5000" required>{{ old('body') }}</textarea><small>A greeting and the Xander Care signature are added automatically.</small></x-form-field>
                    <button class="button button-primary" type="submit">Send Email</button>
                </form>
                @if ($emails->isNotEmpty())
                    <div class="email-history">
                        @foreach ($emails as $email)
                            <article class="email-entry">
                                <div class="email-entry-head"><strong>{{ $email->subject }}</strong><x-email-status :message="$email" /></div>
                                <small>{{ App\Models\EmailMessage::KINDS[$email->kind] ?? $email->kind }} · {{ $email->created_at->format('M j, Y g:i A') }} UTC @if($email->user) · by {{ $email->user->email }} @endif</small>
                                @if ($email->body)<p>{{ $email->body }}</p>@endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </div>

    @if ($person->exists)
        <div class="admin-stack">
            @if ($kind === 'workers')
                <section class="admin-panel">
                    <div class="admin-panel-head"><h2>Assigned customers</h2><span class="admin-pill-neutral">{{ $customers->count() }}</span></div>
                    @forelse ($customers as $customer)
                        <div class="admin-attention-row"><a class="text-link" href="{{ route('admin.people.show', ['customers', $customer]) }}">{{ $customer->name }}</a><x-person-status :person="$customer" /></div>
                    @empty
                        <p class="admin-empty">No customers assigned. Assign this worker from a customer's page.</p>
                    @endforelse
                </section>
            @endif
            <section class="admin-panel">
                <div class="admin-panel-head"><h2>Inquiries</h2><span class="admin-pill-neutral">{{ $inquiries->count() }}</span></div>
                @forelse ($inquiries as $inquiry)
                    <div class="admin-attention-row">
                        <div><a class="text-link" href="{{ route('admin.inquiry', $inquiry) }}">{{ config('care.inquiry_types')[$inquiry->inquiry_type] ?? $inquiry->inquiry_type }}</a><small>{{ $inquiry->created_at->format('M j, Y') }}</small></div>
                        <x-inquiry-status :status="$inquiry->status" />
                    </div>
                @empty
                    <p class="admin-empty">No contact form inquiries.</p>
                @endforelse
            </section>
            <details class="admin-panel home-remove">
                <summary>Remove {{ strtolower($meta['single']) }}</summary>
                <form method="post" action="{{ route('admin.people.destroy', [$kind, $person]) }}">
                    @csrf
                    @method('DELETE')
                    <p>This removes “{{ $person->name }}”. Their inquiries and email records are kept.</p>
                    <button class="button button-outline" type="submit">Remove {{ $meta['single'] }}</button>
                </form>
            </details>
        </div>
    @endif
</div>
@endsection
