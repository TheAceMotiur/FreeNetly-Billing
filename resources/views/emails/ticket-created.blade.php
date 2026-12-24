@extends('emails.layout')

@section('title', 'New support ticket')

@section('content')
    <p>A new support ticket is open.</p>
    <p>
        <strong>#{{ $ticket->id }} — {{ $ticket->subject }}</strong><br>
        Customer: {{ $ticket->user?->name ?? 'Unknown' }} ({{ $ticket->user?->email ?? 'no email' }})<br>
        Category: {{ $ticket->categoryLabel() }} · Priority: {{ $ticket->priorityLabel() }}
    </p>

    <blockquote style="margin:16px 0;padding:12px 16px;background:#f8fafc;border-left:3px solid #068fff;border-radius:6px;">
        {!! nl2br(e($message->body)) !!}
    </blockquote>

    <p><a href="{{ $url }}" style="color:#068fff;">Open the ticket in the admin panel</a></p>
@endsection
