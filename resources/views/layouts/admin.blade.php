<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — FreeNetly Billing</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-800 bg-slate-950/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-lg font-semibold">
                <span class="rounded-md bg-sky-500 px-2 py-0.5 text-sm font-bold text-slate-950">FN</span>
                Admin console
            </a>
            <div class="flex flex-wrap items-center gap-4 text-sm text-slate-400">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="hover:text-white">View site ↗</a>
                <span>{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-700 px-3 py-1.5 text-slate-300 hover:border-slate-500 hover:text-white">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 lg:grid-cols-[220px_1fr]">
        <aside>
            <nav class="flex flex-wrap gap-1 text-sm lg:flex-col lg:gap-0.5">
                <p class="w-full px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Store</p>
                @php
                    $adminLinks = [
                        ['admin.dashboard', 'Dashboard', 'admin.dashboard'],
                        ['admin.orders.index', 'Orders', 'admin.orders.*'],
                        ['admin.licenses.index', 'Licenses', 'admin.licenses.*'],
                        ['admin.plans.index', 'Plans', 'admin.plans.*'],
                    ];
                @endphp
                @foreach ($adminLinks as [$route, $label, $active])
                    <a href="{{ route($route) }}" class="rounded-lg px-3 py-2 {{ request()->routeIs($active) ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">{{ $label }}</a>
                @endforeach

                <p class="w-full px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">System</p>
                <a href="{{ route('admin.users.index') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('admin.users.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">Users</a>
                <a href="{{ route('admin.settings.edit') }}" class="rounded-lg px-3 py-2 {{ request()->routeIs('admin.settings.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-900' }}">Settings</a>
            </nav>

            <div class="mt-6 hidden rounded-xl border border-slate-800 bg-slate-900 p-4 text-xs text-slate-400 lg:block">
                <p class="font-semibold text-slate-300">Quick actions</p>
                <div class="mt-2 flex flex-col gap-1.5">
                    <a href="{{ route('admin.licenses.create') }}" class="text-sky-400 hover:underline">Issue a license</a>
                    <a href="{{ route('admin.plans.create') }}" class="text-sky-400 hover:underline">New plan</a>
                    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="text-sky-400 hover:underline">Pending orders</a>
                </div>
            </div>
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
