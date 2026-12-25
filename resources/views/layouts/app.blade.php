<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head')
</head>
<body class="app-bg min-h-screen text-body antialiased">
    <header class="sticky top-0 z-40 border-b border-line bg-header backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
            <a href="{{ route('home') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
                <x-logo />
            </a>
            <nav class="flex flex-wrap items-center gap-1 text-sm">
                <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'nav-link-active' : '' }}"><x-icon name="home" class="h-4 w-4" /> Home</a>
                <a href="{{ route('pricing') }}" class="nav-link {{ request()->routeIs('pricing', 'checkout.*') ? 'nav-link-active' : '' }}"><x-icon name="credit-card" class="h-4 w-4" /> Pricing</a>
                <a href="{{ route('docs.index') }}" class="nav-link {{ request()->routeIs('docs.*') ? 'nav-link-active' : '' }}"><x-icon name="book-open" class="h-4 w-4" /> Docs</a>
                <a href="{{ route('faq') }}" class="nav-link {{ request()->routeIs('faq') ? 'nav-link-active' : '' }}"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                <a href="{{ route('forum.index') }}" class="nav-link {{ request()->routeIs('forum.*') ? 'nav-link-active' : '' }}"><x-icon name="chat" class="h-4 w-4" /> Forum</a>
                <a href="{{ route('licenses.index') }}" class="nav-link {{ request()->routeIs('licenses.*') ? 'nav-link-active' : '' }}"><x-icon name="key" class="h-4 w-4" /> My License</a>
                <x-theme-toggle />
                <span class="mx-1 hidden h-5 w-px bg-line sm:block"></span>
                @auth
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}" class="nav-link"><x-icon name="shield-check" class="h-4 w-4" /> Admin</a>
                    @endif
                    <a href="{{ route('account.index') }}" class="btn btn-secondary btn-sm"><x-icon name="user-circle" class="h-4 w-4" /> My account</a>
                @else
                    <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'nav-link-active' : '' }}"><x-icon name="user" class="h-4 w-4" /> Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm"><x-icon name="user-plus" class="h-4 w-4" /> Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10">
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

    <footer class="mt-16 border-t border-line bg-surface-deep/70">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <x-logo />
                <p class="mt-4 max-w-sm text-sm text-muted">FreeNetly is a web control panel for Debian and Ubuntu servers. Buy a license, activate it on your server IP and manage it from your account.</p>
                <p class="mt-4 inline-flex items-center gap-2 rounded-full border border-success/25 bg-success/10 px-3 py-1 text-xs font-medium text-success">
                    <x-icon name="shield-check" class="h-4 w-4" /> Payments handled by Polar
                </p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-faint">Product</p>
                <nav class="mt-3 flex flex-col gap-2.5 text-muted">
                    <a href="{{ route('pricing') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="credit-card" class="h-4 w-4" /> Pricing</a>
                    <a href="{{ route('docs.index') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="book-open" class="h-4 w-4" /> Docs</a>
                    <a href="{{ route('faq') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                    <a href="{{ route('forum.index') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="chat" class="h-4 w-4" /> Forum</a>
                    <a href="{{ route('licenses.index') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="key" class="h-4 w-4" /> My License</a>
                </nav>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-faint">Company</p>
                <nav class="mt-3 flex flex-col gap-2.5 text-muted">
                    <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="envelope" class="h-4 w-4" /> Contact</a>
                    <a href="{{ route('terms') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="document-text" class="h-4 w-4" /> Terms of Service</a>
                    <a href="{{ route('privacy') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="lock-closed" class="h-4 w-4" /> Privacy Policy</a>
                    <a href="{{ route('refund') }}" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="receipt-percent" class="h-4 w-4" /> Refund Policy</a>
                </nav>
            </div>
        </div>
        <div class="border-t border-line">
            <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-faint">© {{ date('Y') }} FreeNetly. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
