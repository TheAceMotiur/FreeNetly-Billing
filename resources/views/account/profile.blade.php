@extends('layouts.account')

@section('title', 'Profile and password')

@section('content')
    <div>
        <h1 class="text-2xl font-bold">Profile and password</h1>
        <p class="mt-1 text-sm text-slate-400">Change your name or your password.</p>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('account.profile.update') }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
        @csrf
        @method('PUT')
        <h2 class="text-lg font-semibold">Profile</h2>
        <div>
            <label for="name" class="mb-1 block text-sm text-slate-300">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label for="email" class="mb-1 block text-sm text-slate-300">Email</label>
            <input id="email" type="email" value="{{ $user->email }}" disabled
                   class="w-full cursor-not-allowed rounded-lg border border-slate-800 bg-slate-950 px-3 py-2 text-slate-400">
            <p class="mt-1 text-xs text-slate-500">Your licenses and orders are linked to this email. Contact support to change it.</p>
        </div>
        <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">
            Save profile
        </button>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
        @csrf
        @method('PUT')
        <h2 class="text-lg font-semibold">Change password</h2>
        <div>
            <label for="current_password" class="mb-1 block text-sm text-slate-300">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm text-slate-300">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            <p class="mt-1 text-xs text-slate-500">At least 8 characters.</p>
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-sm text-slate-300">Repeat new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">
            Save password
        </button>
    </form>
@endsection
