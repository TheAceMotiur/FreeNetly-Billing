@extends('layouts.app')

@section('title', 'Community Forum — FreeNetly')
@section('description', 'Ask questions, share tips and discuss FreeNetly installation, licenses, billing and features with the community.')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="chat" class="h-3.5 w-3.5" /> Community</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-heading">Forum</h1>
            <p class="mt-2 max-w-2xl text-muted">Ask questions, share tips and talk about FreeNetly. Log in to open a thread or reply.</p>
        </div>
        @auth
            <a href="{{ route('forum.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" /> New thread
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary">
                <x-icon name="user" class="h-4 w-4" /> Log in to post
            </a>
        @endauth
    </div>

    <div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
        @php
            $categoryTabs = ['all' => 'All topics'] + \App\Models\ForumThread::CATEGORIES;
        @endphp
        @foreach ($categoryTabs as $value => $label)
            @php
                $active = ($value === 'all' && ! array_key_exists((string) $category, \App\Models\ForumThread::CATEGORIES))
                    || $category === $value;
            @endphp
            <a href="{{ route('forum.index', $value === 'all' ? [] : ['category' => $value]) }}"
               class="rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $active ? 'border-accent/40 bg-accent/10 text-accent' : 'border-line bg-chip text-muted hover:text-heading' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($threads->isEmpty())
        <div class="card mt-6 p-6 text-sm text-muted">
            <p>No threads in this topic yet.</p>
            @auth
                <a href="{{ route('forum.create') }}" class="link mt-2 inline-block">Start the first thread</a>
            @endauth
        </div>
    @else
        <div class="card mt-4 divide-y divide-line">
            @foreach ($threads as $thread)
                <article class="flex flex-wrap items-start justify-between gap-3 p-5 transition hover:bg-hover">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($thread->isPinned())
                                <span class="badge border-accent/30 bg-accent/10 text-accent">Pinned</span>
                            @endif
                            @if ($thread->isLocked())
                                <span class="badge border-line-strong bg-chip text-body">Locked</span>
                            @endif
                            <a href="{{ route('forum.show', $thread) }}" class="text-base font-semibold text-body-strong hover:text-accent">{{ $thread->title }}</a>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            {{ $thread->categoryLabel() }} · by {{ $thread->user?->name ?? 'Unknown' }} · {{ $thread->created_at?->format('Y-m-d H:i') }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-4 text-xs text-muted">
                        <span>{{ $thread->replies_count }} {{ \Illuminate\Support\Str::plural('reply', $thread->replies_count) }}</span>
                        <span>{{ $thread->views }} {{ \Illuminate\Support\Str::plural('view', $thread->views) }}</span>
                        <span>{{ $thread->last_reply_at?->diffForHumans() ?? $thread->created_at?->diffForHumans() }}</span>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $threads->links() }}
        </div>
    @endif
@endsection
