<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head', ['robots' => 'noindex, nofollow'])
</head>
<body class="app-bg min-h-screen text-body antialiased">
    <a href="#account-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-heading focus:shadow-lg">Skip to content</a>

    <header class="sticky top-0 z-30 border-b border-line bg-header backdrop-blur-xl">
        <div class="flex h-16 items-center justify-between gap-3 px-3 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
                <button type="button" data-sidebar-open class="theme-toggle lg:hidden" aria-controls="account-sidebar" aria-expanded="false" aria-label="Open account menu">
                    <x-icon name="menu" class="h-[18px] w-[18px]" />
                </button>
                <a href="{{ route('home') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent lg:hidden" aria-label="OneNetly home">
                    <x-logo :compact="true" />
                </a>
                <a href="{{ route('home') }}" class="hidden rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent lg:inline-flex" aria-label="OneNetly home">
                    <x-logo subtitle="My Account" />
                </a>
            </div>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                <span class="hidden lg:inline-flex">
                    <x-theme-toggle />
                </span>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="nav-link hidden text-xs lg:inline-flex"><x-icon name="shield-check" class="h-4 w-4" /> Admin</a>
                @endif
                <a href="{{ route('account.index') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-accent-bg text-xs font-bold text-on-accent sm:hidden" aria-label="My account" title="{{ auth()->user()->name }}">
                    {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </a>
                <span class="hidden items-center gap-2 rounded-full border border-line bg-chip px-3 py-1.5 text-xs font-medium text-body-strong sm:inline-flex">
                    <x-icon name="user-circle" class="h-4 w-4 text-accent" />
                    <span class="max-w-[140px] truncate">{{ auth()->user()->name }}</span>
                </span>
            </div>
        </div>
    </header>

    <div data-sidebar-backdrop class="sidebar-backdrop fixed inset-0 z-40 bg-black/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[240px_1fr] lg:px-8">
        <aside id="account-sidebar" data-sidebar class="site-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[88vw] flex-col overflow-y-auto border-r border-line bg-surface p-4 lg:static lg:z-auto lg:block lg:w-auto lg:max-w-none lg:overflow-visible lg:border-0 lg:bg-transparent lg:p-0" aria-label="Account navigation">
            <div class="mb-4 flex items-center justify-between gap-2 lg:hidden">
                <a href="{{ route('home') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
                    <x-logo subtitle="My Account" />
                </a>
                <button type="button" data-sidebar-close class="theme-toggle" aria-label="Close account menu">
                    <x-icon name="x-mark" class="h-[18px] w-[18px]" />
                </button>
            </div>

            <div class="card flex items-center gap-3 p-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent-bg text-sm font-bold text-on-accent">
                    {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-heading">{{ auth()->user()->name }}</p>
                    <p class="mt-0.5 truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <nav class="mt-4 space-y-0.5 text-sm">
                <p class="px-3.5 py-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-faint">Account</p>
                @php
                    $accountLinks = [
                        ['account.index', 'Overview', 'account.index', 'squares'],
                        ['account.licenses', 'My licenses', 'account.licenses', 'key'],
                        ['account.orders', 'My orders', 'account.orders', 'receipt-percent'],
                        ['account.billing', 'Billing', 'account.billing', 'credit-card'],
                        ['account.profile', 'Profile and password', 'account.profile', 'user-circle'],
                    ];
                @endphp
                @foreach ($accountLinks as [$route, $label, $active, $icon])
                    <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($active) ? 'side-link-active' : '' }}">
                        <x-icon :name="$icon" class="h-4 w-4 shrink-0" /> {{ $label }}
                    </a>
                @endforeach

                <p class="px-3.5 pb-2 pt-4 text-[11px] font-semibold uppercase tracking-[0.14em] text-faint">Help</p>
                <a href="{{ route('account.tickets.index') }}" class="side-link {{ request()->routeIs('account.tickets.*') ? 'side-link-active' : '' }}"><x-icon name="lifebuoy" class="h-4 w-4 shrink-0" /> Support tickets</a>
                <a href="{{ route('forum.index') }}" class="side-link {{ request()->routeIs('forum.*') ? 'side-link-active' : '' }}"><x-icon name="chat" class="h-4 w-4 shrink-0" /> Community forum</a>
                <a href="{{ route('licenses.index') }}" class="side-link"><x-icon name="magnifying-glass" class="h-4 w-4 shrink-0" /> License lookup</a>
                <a href="{{ route('faq') }}" class="side-link"><x-icon name="question-mark-circle" class="h-4 w-4 shrink-0" /> FAQ</a>
                <a href="{{ route('contact') }}" class="side-link"><x-icon name="lifebuoy" class="h-4 w-4 shrink-0" /> Contact support</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="side-link"><x-icon name="shield-check" class="h-4 w-4 shrink-0" /> Admin panel</a>
                @endif
            </nav>

            <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-deep px-3 py-2 lg:hidden">
                <span class="text-xs font-medium text-muted">Appearance</span>
                <x-theme-toggle />
            </div>

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-secondary w-full">
                    <x-icon name="arrow-left-end" class="h-4 w-4" /> Log out
                </button>
            </form>
        </aside>

        <main id="account-content" class="min-w-0">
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
