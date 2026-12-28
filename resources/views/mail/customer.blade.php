@extends('mail.layout')
@section('content')
    <p style="margin-top:0;">{{ $greeting }}</p>
    <p>{!! nl2br(e($body)) !!}</p>
    <p style="margin-bottom:0;">Warm regards,<br>The Xander Care team</p>
@endsection
