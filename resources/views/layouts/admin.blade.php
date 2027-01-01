<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head', ['robots' => 'noindex, nofollow'])
</head>
<body class="app-bg-admin min-h-screen text-body antialiased">
    <a href="#admin-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-heading focus:shadow-lg">Skip to content</a>

    <header class="sticky top-0 z-30 border-b border-line bg-header backdrop-blur-xl">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
                <button type="button" data-sidebar-open class="theme-toggle lg:hidden" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open admin menu">
                    <x-icon name="menu" class="h-[18px] w-[18px]" />
                </button>
                <a href="{{ route('admin.dashboard') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent lg:hidden" aria-label="OneNetly Admin">
                    <x-logo :compact="true" />
                </a>
                <a href="{{ route('admin.dashboard') }}" class="hidden rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent lg:inline-flex" aria-label="OneNetly Admin">
                    <x-logo subtitle="Admin" />
                </a>
            </div>

            <div class="hidden items-center gap-3 text-sm text-muted lg:flex">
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

    <div data-sidebar-backdrop class="sidebar-backdrop fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[228px_1fr] lg:px-8">
        <aside id="admin-sidebar" data-sidebar class="site-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[88vw] flex-col overflow-y-auto border-r border-line bg-surface p-4 lg:static lg:z-auto lg:block lg:w-auto lg:max-w-none lg:overflow-visible lg:border-0 lg:bg-transparent lg:p-0" aria-label="Admin navigation">
            <div class="mb-4 flex items-center justify-between gap-2 lg:hidden">
                <a href="{{ route('admin.dashboard') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
                    <x-logo subtitle="Admin" />
                </a>
                <button type="button" data-sidebar-close class="theme-toggle" aria-label="Close admin menu">
                    <x-icon name="x-mark" class="h-[18px] w-[18px]" />
                </button>
            </div>

            <nav class="flex flex-col gap-0.5 text-sm">
                <p class="px-3.5 py-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-faint">Store</p>
                @php
                    $adminLinks = [
                        ['admin.dashboard', 'Dashboard', 'admin.dashboard', 'squares'],
                        ['admin.orders.index', 'Orders', 'admin.orders.*', 'shopping-bag'],
                        ['admin.tickets.index', 'Tickets', 'admin.tickets.*', 'lifebuoy'],
                        ['admin.forum.index', 'Forum', 'admin.forum.*', 'chat'],
                        ['admin.fleet.index', 'Installed servers', 'admin.fleet.*', 'server'],
                        ['admin.licenses.index', 'Licenses', 'admin.licenses.*', 'key'],
                        ['admin.notices.index', 'Panel notices', 'admin.notices.*', 'chat'],
                        ['admin.plans.index', 'Plans', 'admin.plans.*', 'tag'],
                    ];
                @endphp
                @foreach ($adminLinks as [$route, $label, $active, $icon])
                    <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($active) ? 'side-link-active' : '' }}">
                        <x-icon :name="$icon" class="h-4 w-4 shrink-0" /> {{ $label }}
                    </a>
                @endforeach

                <p class="px-3.5 pb-2 pt-4 text-[11px] font-semibold uppercase tracking-[0.14em] text-faint">System</p>
                <a href="{{ route('admin.users.index') }}" class="side-link {{ request()->routeIs('admin.users.*') ? 'side-link-active' : '' }}"><x-icon name="users" class="h-4 w-4 shrink-0" /> Users</a>
                <a href="{{ route('admin.webhooks.index') }}" class="side-link {{ request()->routeIs('admin.webhooks.*') ? 'side-link-active' : '' }}"><x-icon name="bolt" class="h-4 w-4 shrink-0" /> Webhooks</a>
                <a href="{{ route('admin.settings.edit') }}" class="side-link {{ request()->routeIs('admin.settings.*') ? 'side-link-active' : '' }}"><x-icon name="cog" class="h-4 w-4 shrink-0" /> Settings</a>
            </nav>

            <div class="card mt-6 p-4 text-xs text-muted">
                <p class="flex items-center gap-2 font-semibold text-body-strong"><x-icon name="bolt" class="h-4 w-4 text-accent" /> Quick actions</p>
                <div class="mt-3 flex flex-col gap-2">
                    <a href="{{ route('admin.licenses.create') }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="plus-circle" class="h-4 w-4" /> Issue a license</a>
                    <a href="{{ route('admin.plans.create') }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="plus-circle" class="h-4 w-4" /> New plan</a>
                    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="clock" class="h-4 w-4" /> Pending orders</a>
                    <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}" class="inline-flex items-center gap-2 text-accent transition hover:text-accent-strong"><x-icon name="lifebuoy" class="h-4 w-4" /> Open tickets</a>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-2 lg:hidden">
                <a href="{{ route('account.index') }}" class="side-link text-sm"><x-icon name="user-circle" class="h-4 w-4 shrink-0" /> My dashboard</a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="side-link text-sm"><x-icon name="arrow-top-right" class="h-4 w-4 shrink-0" /> View site</a>
                <div class="mt-1 flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-deep px-3 py-2">
                    <span class="text-xs font-medium text-muted">Appearance</span>
                    <x-theme-toggle />
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" class="mt-1">
                    @csrf
                    <button type="submit" class="btn btn-secondary w-full"><x-icon name="arrow-left-end" class="h-4 w-4" /> Log out</button>
                </form>
            </div>
        </aside>

        <main id="admin-content" class="min-w-0">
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
