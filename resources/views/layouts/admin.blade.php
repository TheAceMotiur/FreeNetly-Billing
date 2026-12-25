<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head', ['robots' => 'noindex, nofollow'])
</head>
<body class="app-bg-admin min-h-screen text-body antialiased">
    <header class="sticky top-0 z-40 border-b border-line bg-header backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
            <a href="{{ route('admin.dashboard') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
                <x-logo subtitle="Admin" />
            </a>
            <div class="flex flex-wrap items-center gap-3 text-sm text-muted">
                <a href="{{ route('account.index') }}" class="nav-link text-xs"><x-icon name="user-circle" class="h-4 w-4" /> My dashboard</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="nav-link text-xs"><x-icon name="arrow-top-right" class="h-4 w-4" /> View site</a>
                <x-theme-toggle />
                <span class="inline-flex items-center gap-2 rounded-full border border-line bg-chip px-3 py-1.5 text-xs font-medium text-body-strong">
                    <x-icon name="shield-check" class="h-4 w-4 text-accent" />
                    {{ auth()->user()->name }}
                </span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm"><x-icon name="arrow-left-end" class="h-4 w-4" /> Log out</button>
                </form>
            </div>
        </div>
    </header>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 lg:grid-cols-[228px_1fr]">
        <aside>
            <nav class="flex flex-wrap gap-1 text-sm lg:flex-col lg:gap-0.5">
                <p class="w-full px-3 py-2 text-[11px] font-semibold uppercase tracking-wider text-faint">Store</p>
                @php
                    $adminLinks = [
                        ['admin.dashboard', 'Dashboard', 'admin.dashboard', 'squares'],
                        ['admin.orders.index', 'Orders', 'admin.orders.*', 'shopping-bag'],
                        ['admin.tickets.index', 'Tickets', 'admin.tickets.*', 'lifebuoy'],
                        ['admin.forum.index', 'Forum', 'admin.forum.*', 'chat'],
                        ['admin.licenses.index', 'Licenses', 'admin.licenses.*', 'key'],
                        ['admin.plans.index', 'Plans', 'admin.plans.*', 'tag'],
                    ];
                @endphp
                @foreach ($adminLinks as [$route, $label, $active, $icon])
                    <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($active) ? 'side-link-active' : '' }}">
                        <x-icon :name="$icon" class="h-4 w-4 shrink-0" /> {{ $label }}
                    </a>
                @endforeach

                <p class="w-full px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-faint">System</p>
                <a href="{{ route('admin.users.index') }}" class="side-link {{ request()->routeIs('admin.users.*') ? 'side-link-active' : '' }}"><x-icon name="users" class="h-4 w-4 shrink-0" /> Users</a>
                <a href="{{ route('admin.webhooks.index') }}" class="side-link {{ request()->routeIs('admin.webhooks.*') ? 'side-link-active' : '' }}"><x-icon name="bolt" class="h-4 w-4 shrink-0" /> Webhooks</a>
                <a href="{{ route('admin.settings.edit') }}" class="side-link {{ request()->routeIs('admin.settings.*') ? 'side-link-active' : '' }}"><x-icon name="cog" class="h-4 w-4 shrink-0" /> Settings</a>
            </nav>

            <div class="card mt-6 hidden p-4 text-xs text-muted lg:block">
                <p class="flex items-center gap-2 font-semibold text-body-strong"><x-icon name="bolt" class="h-4 w-4 text-accent" /> Quick actions</p>
                <div class="mt-3 flex flex-col gap-2">
                    <a href="{{ route('admin.licenses.create') }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="plus-circle" class="h-4 w-4" /> Issue a license</a>
                    <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="plus-circle" class="h-4 w-4" /> New plan</a>
                    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="clock" class="h-4 w-4" /> Pending orders</a>
                    <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="lifebuoy" class="h-4 w-4" /> Open tickets</a>
                </div>
            </div>
        </aside>

        <main class="min-w-0">
            @if (session('status'))
                <div class="alert-success">
                    <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="alert-error">
                    <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
