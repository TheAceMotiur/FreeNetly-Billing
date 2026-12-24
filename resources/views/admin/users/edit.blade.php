@extends('layouts.admin')

@section('title', 'Edit user — Admin')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm text-muted hover:text-heading">← Back to users</a>
    <h1 class="mt-2 text-2xl font-bold">Edit user: {{ $user->name }}</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="mb-1 block text-sm text-body">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm text-body">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1 block text-sm text-body">New password (optional)</label>
                <input id="password" name="password" type="password"
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm text-body">Repeat new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-body">
            <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $user->is_admin)) class="rounded border-line-strong bg-surface-deep">
            Admin (full access to this panel)
        </label>

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Save user
        </button>
    </form>

    @if ($user->id !== auth()->id())
        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-4 max-w-xl rounded-xl border border-danger/30 bg-surface p-6">
            @csrf
            @method('DELETE')
            <h2 class="font-semibold text-danger">Delete user</h2>
            <p class="mt-1 text-xs text-muted">This cannot be undone. This user will no longer be able to log in.</p>
            <button type="submit" class="mt-3 rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
                Delete user
            </button>
        </form>
    @endif
@endsection
