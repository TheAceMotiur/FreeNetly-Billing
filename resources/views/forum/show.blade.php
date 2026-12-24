@extends('layouts.app')

@section('title', $thread->title.' — FreeNetly Forum')

@section('content')
    <div class="max-w-3xl">
        <a href="{{ route('forum.index') }}" class="text-sm text-muted hover:text-heading">← Back to forum</a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="eyebrow"><x-icon name="chat" class="h-3.5 w-3.5" /> {{ $thread->categoryLabel() }}</p>
                <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">{{ $thread->title }}</h1>
                <p class="mt-1 text-sm text-muted">
                    by {{ $thread->user?->name ?? 'Unknown' }} · {{ $thread->created_at?->format('Y-m-d H:i') }} · {{ $thread->views }} {{ \Illuminate\Support\Str::plural('view', $thread->views) }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($thread->isPinned())
                    <span class="badge border-accent/30 bg-accent/10 text-accent">Pinned</span>
                @endif
                @if ($thread->isLocked())
                    <span class="badge border-line-strong bg-chip text-body">Locked</span>
                @endif
            </div>
        </div>

        <article class="card mt-6 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <span class="font-semibold text-body-strong">{{ $thread->user?->name ?? 'Unknown' }}</span>
                <span>{{ $thread->created_at?->format('Y-m-d H:i') }}</span>
            </div>
            <div class="mt-3 text-sm leading-relaxed text-body">{!! nl2br(e($thread->body)) !!}</div>
        </article>

        <h2 class="mt-8 flex items-center gap-2 text-lg font-semibold text-heading">
            <x-icon name="chat" class="h-5 w-5 text-accent" /> {{ $thread->replies->count() }} {{ \Illuminate\Support\Str::plural('reply', $thread->replies->count()) }}
        </h2>

        <div class="mt-4 space-y-4">
            @forelse ($thread->replies as $reply)
                <article class="card p-5 {{ $reply->isFromAdmin() ? 'border-accent/30' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                        <span class="font-semibold text-body-strong">
                            {{ $reply->user?->name ?? 'Former member' }}
                            @if ($reply->isFromAdmin())
                                <span class="ml-1 badge border-accent/30 bg-accent/10 text-accent">FreeNetly team</span>
                            @endif
                        </span>
                        <span>{{ $reply->created_at?->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="mt-3 text-sm leading-relaxed text-body">{!! nl2br(e($reply->body)) !!}</div>
                </article>
            @empty
                <div class="card p-5 text-sm text-muted">No replies yet. Be the first to answer.</div>
            @endforelse
        </div>

        @if ($thread->isLocked())
            <div class="card mt-6 p-5 text-sm text-muted">
                This thread is locked. You cannot add a reply.
                @auth
                    <a href="{{ route('forum.create') }}" class="link ml-1">Start a new thread</a>
                @endauth
            </div>
        @elseif (auth()->check())
            <form method="POST" action="{{ route('forum.reply', $thread) }}" class="card mt-6 space-y-4 p-6">
                @csrf
                <h2 class="text-lg font-semibold text-heading">Post a reply</h2>
                @if ($errors->any())
                    <div class="alert-error">
                        <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif
                <div>
                    <label for="body" class="label">Reply</label>
                    <textarea id="body" name="body" rows="5" maxlength="5000" required class="input">{{ old('body') }}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="arrow-right" class="h-4 w-4" /> Post reply
                </button>
            </form>
        @else
            <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-5 text-sm text-muted">
                <span>Log in to reply to this thread.</span>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm"><x-icon name="user" class="h-4 w-4" /> Log in</a>
            </div>
        @endif
    </div>
@endsection
