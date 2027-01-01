@extends('layouts.admin')

@section('title', 'Panel notices — Admin')

@section('content')
    <div>
        <p class="eyebrow"><x-icon name="chat" class="h-3.5 w-3.5" /> Notices</p>
        <h1 class="mt-2 text-2xl font-bold text-heading">Messages for the panel</h1>
        <p class="mt-1 text-sm text-muted">Active notices are returned with the license answer and shown as a banner inside every panel.</p>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.notices.store') }}" class="card space-y-4 p-6">
            @csrf
            <h2 class="font-semibold text-heading">New notice</h2>
            @if ($errors->any())
                <div class="alert-error">
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif
            <div>
                <label for="title" class="label">Title</label>
                <input id="title" name="title" type="text" maxlength="150" value="{{ old('title') }}" required class="input">
            </div>
            <div>
                <label for="body" class="label">Message</label>
                <textarea id="body" name="body" rows="4" maxlength="2000" required class="input">{{ old('body') }}</textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="level" class="label">Level</label>
                    <select id="level" name="level" class="input">
                        @foreach (\App\Models\PanelNotice::LEVELS as $level)
                            <option value="{{ $level }}" @selected(old('level', 'info') === $level)>{{ ucfirst($level) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="starts_at" class="label">Start (optional)</label>
                    <input id="starts_at" name="starts_at" type="date" value="{{ old('starts_at') }}" class="input">
                </div>
                <div>
                    <label for="ends_at" class="label">End (optional)</label>
                    <input id="ends_at" name="ends_at" type="date" value="{{ old('ends_at') }}" class="input">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-body">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Active
            </label>
            <button type="submit" class="btn btn-primary btn-sm">Save notice</button>
        </form>

        <div class="space-y-4">
            @forelse ($notices as $notice)
                <div class="card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="font-semibold text-heading">{{ $notice->title }}</h2>
                            <p class="mt-1 text-xs uppercase tracking-wide text-muted">{{ $notice->level }}</p>
                        </div>
                        <span class="badge {{ $notice->is_active ? 'border-success/30 bg-success/10 text-success' : 'border-line-strong bg-chip text-body' }}">
                            {{ $notice->is_active ? 'Active' : 'Hidden' }}
                        </span>
                    </div>
                    <p class="mt-3 whitespace-pre-line text-sm text-body">{{ $notice->body }}</p>
                    @if ($notice->starts_at || $notice->ends_at)
                        <p class="mt-2 text-xs text-muted">
                            {{ $notice->starts_at?->format('Y-m-d') ?? 'now' }} to {{ $notice->ends_at?->format('Y-m-d') ?? 'no end' }}
                        </p>
                    @endif
                    <div class="mt-4 flex gap-2">
                        <form method="POST" action="{{ route('admin.notices.toggle', $notice) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">{{ $notice->is_active ? 'Hide' : 'Show' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-secondary btn-sm text-danger">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="card p-6 text-sm text-muted">No notice yet.</div>
            @endforelse
        </div>
    </div>
@endsection
