@extends('layouts.app')

@section('title', 'Create an account — FreeNetly Billing')

@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-2xl font-bold">Create an account</h1>
        <p class="mt-1 text-sm text-slate-400">Use the same email as your order to see your licenses.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
            @csrf
            <div>
                <label for="name" class="mb-1 block text-sm text-slate-300">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label for="email" class="mb-1 block text-sm text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm text-slate-300">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
                <p class="mt-1 text-xs text-slate-500">At least 8 characters.</p>
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm text-slate-300">Repeat password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
                Create account
            </button>
        </form>

        <p class="mt-4 text-sm text-slate-400">
            Already have an account? <a href="{{ route('login') }}" class="text-sky-400 hover:underline">Log in</a>
        </p>
    </div>
@endsection
