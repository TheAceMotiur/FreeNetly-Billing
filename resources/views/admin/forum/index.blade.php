@extends('layouts.admin')

@section('title', 'Forum — Admin')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="chat" class="h-3.5 w-3.5" /> Community</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Forum moderation</h1>
            <p class="mt-1 text-sm text-muted">Pin, lock or delete forum threads.</p>
        </div>
        <a href="{{ route('forum.index') }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
            <x-icon name="arrow-top-right" class="h-4 w-4" /> View forum
        </a>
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
            <a href="{{ route('admin.forum.index', $value === 'all' ? [] : ['category' => $value]) }}"
               class="rounded-full border px-3 py-1.5 text-xs font-medium transition {{ $active ? 'border-accent/40 bg-accent/10 text-accent' : 'border-line bg-chip text-muted hover:text-heading' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if ($threads->isEmpty())
        <div class="card mt-6 p-6 text-sm text-muted">No forum threads match this filter.</div>
    @else
        <div class="table-wrap mt-4">
            <table class="w-full text-left text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Thread</th>
                        <th class="px-4 py-3">Author</th>
                        <th class="px-4 py-3">Replies</th>
                        <th class="px-4 py-3">Last activity</th>
                        <th class="px-4 py-3">Flags</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($threads as $thread)
                        <tr class="transition hover:bg-hover">
                            <td class="px-4 py-3">
                                <p class="font-medium text-body-strong">{{ $thread->title }}</p>
                                <p class="mt-0.5 text-xs text-faint">#{{ $thread->id }} · {{ $thread->categoryLabel() }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-body">{{ $thread->user?->name ?? 'Unknown' }}</p>
                                <p class="text-xs text-muted">{{ $thread->user?->email }}</p>
                            </td>
                            <td class="px-4 py-3 text-body">{{ $thread->replies_count }}</td>
                            <td class="px-4 py-3 text-muted">{{ $thread->last_reply_at?->format('Y-m-d H:i') ?? $thread->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @if ($thread->isPinned())
                                        <span class="badge border-accent/30 bg-accent/10 text-accent">Pinned</span>
                                    @endif
                                    @if ($thread->isLocked())
                                        <span class="badge border-line-strong bg-chip text-body">Locked</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.forum.show', $thread) }}" class="link">Manage</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $threads->links() }}
        </div>
    @endif
@endsection
