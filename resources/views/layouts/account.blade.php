<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head', ['robots' => 'noindex, nofollow'])
</head>
<body class="app-bg min-h-screen text-body antialiased">
    <header class="sticky top-0 z-40 border-b border-line bg-header backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
            <a href="{{ route('home') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
                <x-logo />
            </a>
            <nav class="flex flex-wrap items-center gap-1 text-sm text-body">
                <a href="{{ route('pricing') }}" class="nav-link"><x-icon name="credit-card" class="h-4 w-4" /> Pricing</a>
                <a href="{{ route('docs.index') }}" class="nav-link"><x-icon name="book-open" class="h-4 w-4" /> Docs</a>
                <a href="{{ route('faq') }}" class="nav-link"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                <a href="{{ route('licenses.index') }}" class="nav-link"><x-icon name="key" class="h-4 w-4" /> License lookup</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="nav-link"><x-icon name="shield-check" class="h-4 w-4" /> Admin</a>
                @endif
                <x-theme-toggle />
                <span class="ml-1 inline-flex items-center gap-2 rounded-full border border-line bg-chip px-3 py-1.5 text-xs font-medium text-body-strong">
                    <x-icon name="user-circle" class="h-4 w-4 text-accent" />
                    <span class="max-w-[140px] truncate">{{ auth()->user()->name }}</span>
                </span>
            </nav>
        </div>
    </header>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 lg:grid-cols-[240px_1fr]">
        <aside>
            <div class="card flex items-center gap-3 p-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#068fff] to-[#9b50d7] text-sm font-bold text-on-accent">
                    {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-heading">{{ auth()->user()->name }}</p>
                    <p class="mt-0.5 truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <nav class="mt-4 space-y-1 text-sm">
                <p class="px-3 py-2 text-[11px] font-semibold uppercase tracking-wider text-faint">Account</p>
                @php
                    $accountLinks = [
                        ['account.index', 'Overview', 'account.index', 'squares'],
                        ['account.licenses', 'My licenses', 'account.licenses', 'key'],
                        ['account.orders', 'My orders', 'account.orders', 'receipt-percent'],
                        ['account.profile', 'Profile and password', 'account.profile', 'user-circle'],
                    ];
                @endphp
                @foreach ($accountLinks as [$route, $label, $active, $icon])
                    <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($active) ? 'side-link-active' : '' }}">
                        <x-icon :name="$icon" class="h-4 w-4 shrink-0" /> {{ $label }}
                    </a>
                @endforeach

                <p class="px-3 pb-2 pt-4 text-[11px] font-semibold uppercase tracking-wider text-faint">Help</p>
                <a href="{{ route('account.tickets.index') }}" class="side-link {{ request()->routeIs('account.tickets.*') ? 'side-link-active' : '' }}"><x-icon name="lifebuoy" class="h-4 w-4 shrink-0" /> Support tickets</a>
                <a href="{{ route('forum.index') }}" class="side-link {{ request()->routeIs('forum.*') ? 'side-link-active' : '' }}"><x-icon name="chat" class="h-4 w-4 shrink-0" /> Community forum</a>
                <a href="{{ route('licenses.index') }}" class="side-link"><x-icon name="magnifying-glass" class="h-4 w-4 shrink-0" /> License lookup</a>
                <a href="{{ route('faq') }}" class="side-link"><x-icon name="question-mark-circle" class="h-4 w-4 shrink-0" /> FAQ</a>
                <a href="{{ route('contact') }}" class="side-link"><x-icon name="lifebuoy" class="h-4 w-4 shrink-0" /> Contact support</a>
            </nav>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 px-1">
                @csrf
                <button type="submit" class="btn btn-secondary w-full">
                    <x-icon name="arrow-left-end" class="h-4 w-4" /> Log out
                </button>
            </form>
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
