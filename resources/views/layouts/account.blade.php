<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'My account') — FreeNetly Billing</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-800 bg-slate-950/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                <span class="rounded-md bg-sky-500 px-2 py-0.5 text-sm font-bold text-slate-950">FN</span>
                FreeNetly Billing
            </a>
            <nav class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-300">
                <a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a>
                <a href="{{ route('docs.index') }}" class="hover:text-white">Docs</a>
                <a href="{{ route('faq') }}" class="hover:text-white">FAQ</a>
                <a href="{{ route('licenses.index') }}" class="hover:text-white">License lookup</a>
                <span class="hidden text-slate-500 sm:inline">|</span>
                <span class="text-slate-400">{{ auth()->user()->name }}</span>
            </nav>
        </div>
    </header>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 lg:grid-cols-[230px_1fr]">
        <aside>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-4">
                <p class="truncate font-semibold">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 truncate text-xs text-slate-400">{{ auth()->user()->email }}</p>
            </div>

            <nav class="mt-4 space-y-1 text-sm">
                <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Account</p>
                @php
                    $accountLinks = [
                        ['account.index', 'Overview', 'account.index'],
                        ['account.licenses', 'My licenses', 'account.licenses'],
                        ['account.orders', 'My orders', 'account.orders'],
                        ['account.profile', 'Profile and password', 'account.profile'],
                    ];
                @endphp
                @foreach ($accountLinks as [$route, $label, $active])
                    <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2 {{ request()->routeIs($active) ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">{{ $label }}</a>
                @endforeach

                <p class="px-3 pb-2 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Help</p>
                <a href="{{ route('licenses.index') }}" class="block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-900">License lookup</a>
                <a href="{{ route('faq') }}" class="block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-900">FAQ</a>
                <a href="{{ route('contact') }}" class="block rounded-lg px-3 py-2 text-slate-300 hover:bg-slate-900">Contact support</a>
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 px-1">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500">
                    Log out
                </button>
            </form>
        </aside>

        <main class="min-w-0">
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
    </div>
</body>
</html>
