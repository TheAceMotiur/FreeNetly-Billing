<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head')
</head>
<body class="app-bg flex min-h-screen items-center justify-center px-4 text-slate-100 antialiased">
    <div class="w-full max-w-sm">
        <div class="mb-6 flex justify-center">
            <a href="{{ route('home') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-400">
                <x-logo subtitle="Admin" />
            </a>
        </div>
        <div class="card p-6">
            <h1 class="flex items-center gap-2 text-xl font-bold text-white">
                <x-icon name="lock-closed" class="h-5 w-5 text-sky-400" /> Admin login
            </h1>
            <p class="mt-1 text-sm text-slate-400">Sign in to manage orders, licenses and plans.</p>

            @if ($errors->any())
                <div class="alert-error mt-4">
                    <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-5 space-y-4">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input">
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <input id="password" name="password" type="password" required class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-400">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-600 bg-slate-950">
                    Remember me
                </label>
                <button type="submit" class="btn btn-primary w-full">
                    <x-icon name="arrow-right" class="h-4 w-4" /> Log in
                </button>
            </form>
        </div>
    </div>
</body>
</html>
