@extends('emails.layout')

@section('title', 'New reply on your forum thread')

@section('content')
    <p>
        Hello {{ $thread->user?->name ?? 'there' }}, {{ $reply->user?->name ?? 'A forum member' }} replied to your forum thread <strong>{{ $thread->title }}</strong>.
    </p>

    <blockquote style="margin:16px 0;padding:12px 16px;background:#f8fafc;border-left:3px solid #068fff;border-radius:6px;">
        {!! nl2br(e($reply->body)) !!}
    </blockquote>

    <p>
        <a href="{{ $url }}" style="color:#068fff;">View the thread and reply</a>
    </p>
@endsection
