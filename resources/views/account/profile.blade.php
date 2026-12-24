@extends('layouts.account')

@section('title', 'Profile and Password — FreeNetly')

@section('content')
    <div>
        <p class="eyebrow"><x-icon name="user-circle" class="h-3.5 w-3.5" /> Account</p>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Profile and password</h1>
        <p class="mt-1 text-sm text-muted">Change your name or your password.</p>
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

    <form method="POST" action="{{ route('account.profile.update') }}" class="card mt-6 max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <h2 class="flex items-center gap-2 text-lg font-semibold text-heading">
            <x-icon name="user" class="h-5 w-5 text-accent" /> Profile
        </h2>
        <div>
            <label for="name" class="label">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="input">
        </div>
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" type="email" value="{{ $user->email }}" disabled
                   class="input cursor-not-allowed text-muted opacity-70">
            <p class="mt-1.5 text-xs text-faint">Your licenses and orders are linked to this email. Contact support to change it.</p>
        </div>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="h-4 w-4" /> Save profile
        </button>
    </form>

    <form method="POST" action="{{ route('account.password.update') }}" class="card mt-6 max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')
        <h2 class="flex items-center gap-2 text-lg font-semibold text-heading">
            <x-icon name="lock-closed" class="h-5 w-5 text-accent" /> Change password
        </h2>
        <div>
            <label for="current_password" class="label">Current password</label>
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
        </div>
        <div>
            <label for="password" class="label">New password</label>
            <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
            <p class="mt-1.5 text-xs text-faint">At least 8 characters.</p>
        </div>
        <div>
            <label for="password_confirmation" class="label">Repeat new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>
        <button type="submit" class="btn btn-primary">
            <x-icon name="check" class="h-4 w-4" /> Save password
        </button>
    </form>
@endsection
