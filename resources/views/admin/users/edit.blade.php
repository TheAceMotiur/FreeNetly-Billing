@extends('layouts.admin')

@section('title', 'Edit user — Admin')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to users</a>
    <h1 class="mt-2 text-2xl font-bold">Edit user: {{ $user->name }}</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="mb-1 block text-sm text-slate-300">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm text-slate-300">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1 block text-sm text-slate-300">New password (optional)</label>
                <input id="password" name="password" type="password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm text-slate-300">Repeat new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-300">
            <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $user->is_admin)) class="rounded border-slate-600 bg-slate-950">
            Admin (full access to this panel)
        </label>

        <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
            Save user
        </button>
    </form>

    @if ($user->id !== auth()->id())
        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-4 max-w-xl rounded-xl border border-rose-900 bg-slate-900 p-6">
            @csrf
            @method('DELETE')
            <h2 class="font-semibold text-rose-300">Delete user</h2>
            <p class="mt-1 text-xs text-slate-400">This cannot be undone. This user will no longer be able to log in.</p>
            <button type="submit" class="mt-3 rounded-lg border border-rose-700 px-4 py-2 text-sm text-rose-300 hover:bg-rose-950">
                Delete user
            </button>
        </form>
    @endif
@endsection
