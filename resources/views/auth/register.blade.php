@extends('layouts.app')

@section('title', 'Create an Account — FreeNetly')
@section('description', 'Create a free FreeNetly account to keep all your licenses, server IP activations and orders in one place.')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="mx-auto max-w-md">
        <div class="text-center">
            <span class="icon-tile mx-auto"><x-icon name="user-plus" class="h-5 w-5" /></span>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-heading">Create an account</h1>
            <p class="mt-1 text-sm text-muted">Use the same email as your order to see your licenses.</p>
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

        <form method="POST" action="{{ route('register.store') }}" class="card mt-6 space-y-4 p-6">
            @csrf
            <div>
                <label for="name" class="label">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="input">
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="input">
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                <p class="mt-1.5 text-xs text-faint">At least 8 characters.</p>
            </div>
            <div>
                <label for="password_confirmation" class="label">Repeat password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <button type="submit" class="btn btn-primary w-full">
                <x-icon name="user-plus" class="h-4 w-4" /> Create account
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-muted">
            Already have an account? <a href="{{ route('login') }}" class="link">Log in</a>
        </p>
    </div>
@endsection
