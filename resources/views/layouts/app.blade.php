<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FreeNetly Billing')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="border-b border-slate-800 bg-slate-900/80">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                <span class="rounded-md bg-sky-500 px-2 py-0.5 text-sm font-bold text-slate-950">FN</span>
                FreeNetly Billing
            </a>
            <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-300">
                <a href="{{ route('pricing') }}" class="{{ request()->routeIs('pricing', 'checkout.*') ? 'text-sky-400' : 'hover:text-white' }}">Pricing</a>
                <a href="{{ route('docs.index') }}" class="{{ request()->routeIs('docs.*') ? 'text-sky-400' : 'hover:text-white' }}">Docs</a>
                <a href="{{ route('licenses.index') }}" class="{{ request()->routeIs('licenses.*') ? 'text-sky-400' : 'hover:text-white' }}">My License</a>
                @auth
                    <a href="{{ route('account.index') }}" class="{{ request()->routeIs('account.*') ? 'text-sky-400' : 'hover:text-white' }}">My account</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.*') ? 'text-sky-400' : 'hover:text-white' }}">Admin</a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'text-sky-400' : 'hover:text-white' }}">Log in</a>
                    <a href="{{ route('register') }}" class="{{ request()->routeIs('register') ? 'text-sky-400' : 'hover:text-white' }}">Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-700 bg-emerald-950 px-4 py-3 text-sm text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-10 border-t border-slate-800 py-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 text-xs text-slate-500">
            <p>FreeNetly Billing — license sales for the FreeNetly Web Control Panel</p>
            <nav class="flex gap-5">
                <a href="{{ route('pricing') }}" class="hover:text-slate-300">Pricing</a>
                <a href="{{ route('docs.index') }}" class="hover:text-slate-300">Docs</a>
                <a href="{{ route('licenses.index') }}" class="hover:text-slate-300">My License</a>
                @auth
                    <a href="{{ route('account.index') }}" class="hover:text-slate-300">My account</a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-slate-300">Log in</a>
                @endauth
            </nav>
        </div>
    </footer>
</body>
</html>
