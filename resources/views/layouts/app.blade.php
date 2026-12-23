<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FreeNetly Billing')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-800 bg-slate-950/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                <span class="rounded-md bg-sky-500 px-2 py-0.5 text-sm font-bold text-slate-950">FN</span>
                FreeNetly Billing
            </a>
            <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-300">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'text-sky-400' : 'hover:text-white' }}">Home</a>
                <a href="{{ route('pricing') }}" class="{{ request()->routeIs('pricing', 'checkout.*') ? 'text-sky-400' : 'hover:text-white' }}">Pricing</a>
                <a href="{{ route('docs.index') }}" class="{{ request()->routeIs('docs.*') ? 'text-sky-400' : 'hover:text-white' }}">Docs</a>
                <a href="{{ route('faq') }}" class="{{ request()->routeIs('faq') ? 'text-sky-400' : 'hover:text-white' }}">FAQ</a>
                <a href="{{ route('licenses.index') }}" class="{{ request()->routeIs('licenses.*') ? 'text-sky-400' : 'hover:text-white' }}">My License</a>
                @auth
                    <a href="{{ route('account.index') }}" class="rounded-lg border border-slate-700 px-3 py-1.5 {{ request()->routeIs('account.*') ? 'border-sky-500 text-sky-400' : 'hover:border-slate-500 hover:text-white' }}">My account</a>
                @else
                    <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'text-sky-400' : 'hover:text-white' }}">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-sky-500 px-3 py-1.5 font-semibold text-slate-950 hover:bg-sky-400">Create account</a>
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

    <footer class="mt-10 border-t border-slate-800 bg-slate-950 py-8">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 text-sm sm:grid-cols-3">
            <div>
                <p class="flex items-center gap-2 font-semibold">
                    <span class="rounded-md bg-sky-500 px-2 py-0.5 text-xs font-bold text-slate-950">FN</span>
                    FreeNetly Billing
                </p>
                <p class="mt-2 text-xs text-slate-500">License sales for the FreeNetly Web Control Panel.</p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Product</p>
                <nav class="mt-2 flex flex-col gap-1.5 text-slate-400">
                    <a href="{{ route('pricing') }}" class="hover:text-slate-200">Pricing</a>
                    <a href="{{ route('docs.index') }}" class="hover:text-slate-200">Docs</a>
                    <a href="{{ route('faq') }}" class="hover:text-slate-200">FAQ</a>
                    <a href="{{ route('licenses.index') }}" class="hover:text-slate-200">My License</a>
                </nav>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Company</p>
                <nav class="mt-2 flex flex-col gap-1.5 text-slate-400">
                    <a href="{{ route('contact') }}" class="hover:text-slate-200">Contact</a>
                    <a href="{{ route('terms') }}" class="hover:text-slate-200">Terms of Service</a>
                    <a href="{{ route('privacy') }}" class="hover:text-slate-200">Privacy Policy</a>
                    <a href="{{ route('refund') }}" class="hover:text-slate-200">Refund Policy</a>
                </nav>
            </div>
        </div>
        <p class="mx-auto mt-8 max-w-6xl px-4 text-xs text-slate-500">© {{ date('Y') }} FreeNetly. Payments are handled by Polar.</p>
    </footer>
</body>
</html>
