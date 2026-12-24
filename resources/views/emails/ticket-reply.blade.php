@extends('emails.layout')

@section('title', $toAdmin ? 'New customer reply' : 'Support replied to your ticket')

@section('content')
    <p>
        @if ($toAdmin)
            The customer replied to ticket <strong>#{{ $ticket->id }} — {{ $ticket->subject }}</strong>.
        @else
            Hello {{ $ticket->user?->name ?? 'there' }}, support replied to your ticket <strong>#{{ $ticket->id }} — {{ $ticket->subject }}</strong>.
        @endif
    </p>

    <blockquote style="margin:16px 0;padding:12px 16px;background:#f8fafc;border-left:3px solid #068fff;border-radius:6px;">
        {!! nl2br(e($message->body)) !!}
    </blockquote>

    <p>
        <a href="{{ $url }}" style="color:#068fff;">
            {{ $toAdmin ? 'Open the ticket in the admin panel' : 'View the ticket and reply' }}
        </a>
    </p>
@endsection
