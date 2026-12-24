@extends('layouts.app')

@section('title', 'New Forum Thread — FreeNetly')

@section('content')
    <div class="max-w-3xl">
        <a href="{{ route('forum.index') }}" class="text-sm text-muted hover:text-heading">← Back to forum</a>

        <div class="mt-3">
            <p class="eyebrow"><x-icon name="chat" class="h-3.5 w-3.5" /> Forum</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Start a new thread</h1>
            <p class="mt-1 text-sm text-muted">Describe your question or idea. Do not post passwords or full license keys.</p>
        </div>

        @if ($errors->any())
            <div class="alert-error mt-4">
                <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('forum.store') }}" class="card mt-6 space-y-4 p-6">
            @csrf
            <div>
                <label for="title" class="label">Title</label>
                <input id="title" name="title" type="text" maxlength="150" value="{{ old('title') }}" required class="input">
            </div>
            <div>
                <label for="category" class="label">Topic</label>
                <select id="category" name="category" required class="input">
                    @foreach (\App\Models\ForumThread::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', 'general') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="body" class="label">Message</label>
                <textarea id="body" name="body" rows="8" maxlength="5000" required class="input">{{ old('body') }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">
                <x-icon name="check" class="h-4 w-4" /> Post thread
            </button>
        </form>
    </div>
@endsection
