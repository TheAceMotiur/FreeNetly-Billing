@extends('layouts.app')

@section('title', 'Log in — FreeNetly Billing')

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-2xl font-bold">Log in</h1>
        <p class="mt-1 text-sm text-slate-400">Open your account to see your orders and licenses.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-sm text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm text-slate-300">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-400">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-600 bg-slate-950">
                Remember me
            </label>
            <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
                Log in
            </button>
        </form>

        <p class="mt-4 text-sm text-slate-400">
            New here? <a href="{{ route('register') }}" class="text-sky-400 hover:underline">Create an account</a>
        </p>
    </div>
@endsection
