@extends('layouts.admin')

@section('title', 'Forum Thread #'.$thread->id.' — Admin')

@section('content')
    <a href="{{ route('admin.forum.index') }}" class="text-sm text-muted hover:text-heading">← Back to forum moderation</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold">{{ $thread->title }}</h1>
            <p class="mt-1 text-sm text-muted">
                #{{ $thread->id }} · {{ $thread->categoryLabel() }} · by {{ $thread->user?->name ?? 'Unknown' }}
                ({{ $thread->user?->email ?? '—' }}) · {{ $thread->created_at?->format('Y-m-d H:i') }}
            </p>
        </div>
        <a href="{{ route('forum.show', $thread) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
            <x-icon name="arrow-top-right" class="h-4 w-4" /> View on site
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <article class="rounded-xl border border-line bg-surface p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                    <span class="font-semibold text-body-strong">{{ $thread->user?->name ?? 'Unknown' }}</span>
                    <span>{{ $thread->created_at?->format('Y-m-d H:i') }}</span>
                </div>
                <div class="mt-3 text-sm leading-relaxed text-body">{!! nl2br(e($thread->body)) !!}</div>
            </article>

            @foreach ($thread->replies as $reply)
                <article class="rounded-xl border border-line bg-surface p-5 {{ $reply->isFromAdmin() ? 'border-accent/30' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                        <span class="font-semibold text-body-strong">
                            {{ $reply->user?->name ?? 'Former member' }}
                            @if ($reply->user)
                                <span class="font-normal text-muted">({{ $reply->user->email }})</span>
                            @endif
                        </span>
                        <span>{{ $reply->created_at?->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="mt-3 text-sm leading-relaxed text-body">{!! nl2br(e($reply->body)) !!}</div>
                    <form method="POST" action="{{ route('admin.forum.replies.destroy', [$thread, $reply]) }}" class="mt-4">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secondary btn-sm">Delete reply</button>
                    </form>
                </article>
            @endforeach
        </div>

        <div class="space-y-4">
            <form method="POST" action="{{ route('admin.forum.update', $thread) }}" class="rounded-xl border border-line bg-surface p-5">
                @csrf
                @method('PUT')
                <h2 class="font-semibold">Moderation</h2>
                <div class="mt-3 space-y-3 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_pinned" value="1" @checked($thread->isPinned()) class="h-4 w-4">
                        <span>Pin this thread</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_locked" value="1" @checked($thread->isLocked()) class="h-4 w-4">
                        <span>Lock replies</span>
                    </label>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm mt-4">Save thread</button>
            </form>

            <form method="POST" action="{{ route('admin.forum.destroy', $thread) }}" class="rounded-xl border border-danger/30 bg-surface p-5">
                @csrf
                @method('DELETE')
                <h2 class="font-semibold">Delete thread</h2>
                <p class="mt-1 text-xs text-muted">This deletes the thread and all its replies.</p>
                <button type="submit" class="btn btn-secondary btn-sm mt-3">Delete thread</button>
            </form>
        </div>
    </div>
@endsection
