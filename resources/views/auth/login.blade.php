@extends('layouts.app')

@section('title', 'Log In — FreeNetly Account')
@section('description', 'Log in to your FreeNetly account to view your licenses, activations and orders.')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="mx-auto max-w-md">
        <div class="text-center">
            <span class="icon-tile mx-auto"><x-icon name="user-circle" class="h-5 w-5" /></span>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-heading">Log in</h1>
            <p class="mt-1 text-sm text-muted">Open your account to see your orders and licenses.</p>
        </div>

        @if ($errors->any())
            <div class="alert-error mt-4">
                <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="card mt-6 space-y-4 p-6">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input">
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="remember" value="1" class="rounded border-line-strong bg-surface-deep">
                Remember me
            </label>
            <button type="submit" class="btn btn-primary w-full">
                <x-icon name="arrow-right" class="h-4 w-4" /> Log in
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-muted">
            New here? <a href="{{ route('register') }}" class="link">Create an account</a>
        </p>
    </div>
@endsection
