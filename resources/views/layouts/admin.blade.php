<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin — FreeNetly Billing')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
    <header class="border-b border-slate-800 bg-slate-900/80">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-lg font-semibold">
                <span class="rounded-md bg-sky-500 px-2 py-0.5 text-sm font-bold text-slate-950">FN</span>
                Admin
            </a>
            <nav class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-slate-300">
                @php
                    $links = [
                        'admin.dashboard' => ['Dashboard', 'admin.dashboard'],
                        'admin.orders.' => ['Orders', 'admin.orders.index'],
                        'admin.licenses.' => ['Licenses', 'admin.licenses.index'],
                        'admin.plans.' => ['Plans', 'admin.plans.index'],
                        'admin.users.' => ['Users', 'admin.users.index'],
                        'admin.settings.' => ['Settings', 'admin.settings.edit'],
                    ];
                @endphp
                @foreach ($links as $prefix => [$label, $route])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($prefix.'*') ? 'text-sky-400' : 'hover:text-white' }}">{{ $label }}</a>
                @endforeach
                <a href="{{ route('pricing') }}" class="hover:text-white">Site</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-white">Log out</button>
                </form>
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
</body>
</html>
