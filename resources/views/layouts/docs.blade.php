<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Docs') — FreeNetly Billing</title>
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
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a>
                <a href="{{ route('docs.index') }}" class="text-sky-400">Docs</a>
                <a href="{{ route('faq') }}" class="hover:text-white">FAQ</a>
                <a href="{{ route('licenses.index') }}" class="hover:text-white">My License</a>
                @auth
                    <a href="{{ route('account.index') }}" class="hover:text-white">My account</a>
                @else
                    <a href="{{ route('login') }}" class="hover:text-white">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-sky-500 px-3 py-1.5 font-semibold text-slate-950 hover:bg-sky-400">Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 lg:grid-cols-[220px_1fr]">
        <aside>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Documentation</p>
            <nav class="mt-3 space-y-1 text-sm">
                <a href="{{ route('docs.index') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('docs.index') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">Overview</a>
                @foreach (\App\Http\Controllers\DocsController::PAGES as $slug => $label)
                    <a href="{{ route('docs.show', $slug) }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('docs.show') && request()->route('page') === $slug ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('faq') }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs('faq') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">Full FAQ</a>
            </nav>
        </aside>

        <main class="min-w-0">
            @yield('content')
        </main>
    </div>

    <footer class="mt-10 border-t border-slate-800 py-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 text-xs text-slate-500">
            <p>FreeNetly Billing — license sales for the FreeNetly Web Control Panel</p>
            <nav class="flex flex-wrap gap-5">
                <a href="{{ route('pricing') }}" class="hover:text-slate-300">Pricing</a>
                <a href="{{ route('faq') }}" class="hover:text-slate-300">FAQ</a>
                <a href="{{ route('contact') }}" class="hover:text-slate-300">Contact</a>
                <a href="{{ route('terms') }}" class="hover:text-slate-300">Terms</a>
                <a href="{{ route('privacy') }}" class="hover:text-slate-300">Privacy</a>
            </nav>
        </div>
    </footer>
</body>
</html>
