@extends('mail.layout')
@section('content')
    <h1 style="font-size:20px;margin:0 0 16px;">New Xander Care inquiry</h1>
    <p><strong>Name</strong> {{ $inquiry->name }}</p>
    <p><strong>Email</strong> {{ $inquiry->email }}</p>
    @if ($inquiry->phone)
        <p><strong>Phone</strong> {{ $inquiry->phone }}</p>
    @endif
    <p><strong>City or ZIP code</strong> {{ $inquiry->location }}</p>
    <p><strong>Inquiry type</strong> {{ config('care.inquiry_types')[$inquiry->inquiry_type] }}</p>
    @if ($titles = $inquiry->serviceTitles($site))
        <p><strong>Planned services</strong> {{ implode(', ', $titles) }}</p>
    @endif
    <p><strong>Launch update consent</strong> {{ $inquiry->launch_updates_at ? 'Yes' : 'No' }}</p>
    <p style="background:#f3f5f8;padding:14px;border-radius:6px;">{!! nl2br(e($inquiry->message)) !!}</p>
    <p><a href="{{ route('admin.inquiry', $inquiry) }}" style="color:#132a56;font-weight:bold;">Open in the admin dashboard</a></p>
@endsection
