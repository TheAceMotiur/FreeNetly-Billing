@extends('layouts.admin')

@section('title', 'New user — Admin')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm text-muted hover:text-heading">← Back to users</a>
    <h1 class="mt-2 text-2xl font-bold">New user</h1>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.users.store') }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf

        <div>
            <label for="name" class="mb-1 block text-sm text-body">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm text-body">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1 block text-sm text-body">Password</label>
                <input id="password" name="password" type="password" required
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm text-body">Repeat password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-body">
            <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', true)) class="rounded border-line-strong bg-surface-deep">
            Admin (full access to this panel)
        </label>

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Create user
        </button>
    </form>
@endsection
