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
                <a href="{{ route('home') }}" class="nav-link"><x-icon name="home" class="h-4 w-4" /> Home</a>
                <a href="{{ route('pricing') }}" class="nav-link"><x-icon name="credit-card" class="h-4 w-4" /> Pricing</a>
                <a href="{{ route('docs.index') }}" class="nav-link nav-link-active"><x-icon name="book-open" class="h-4 w-4" /> Docs</a>
                <a href="{{ route('faq') }}" class="nav-link"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                <a href="{{ route('licenses.index') }}" class="nav-link"><x-icon name="key" class="h-4 w-4" /> My License</a>
                <x-theme-toggle />
                @auth
                    <a href="{{ route('account.index') }}" class="btn btn-secondary btn-sm"><x-icon name="user-circle" class="h-4 w-4" /> My account</a>
                @else
                    <a href="{{ route('login') }}" class="nav-link"><x-icon name="user" class="h-4 w-4" /> Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm"><x-icon name="user-plus" class="h-4 w-4" /> Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 lg:grid-cols-[230px_1fr]">
        <aside>
            <div class="card p-4">
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted">
                    <x-icon name="book-open" class="h-4 w-4 text-accent" /> Documentation
                </p>
                <nav class="mt-3 space-y-1 text-sm">
                    <a href="{{ route('docs.index') }}" class="side-link {{ request()->routeIs('docs.index') ? 'side-link-active' : '' }}"><x-icon name="squares" class="h-4 w-4" /> Overview</a>
                    @foreach (\App\Http\Controllers\DocsController::PAGES as $slug => $label)
                        <a href="{{ route('docs.show', $slug) }}" class="side-link {{ request()->routeIs('docs.show') && request()->route('page') === $slug ? 'side-link-active' : '' }}">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('faq') }}" class="side-link {{ request()->routeIs('faq') ? 'side-link-active' : '' }}"><x-icon name="question-mark-circle" class="h-4 w-4" /> Full FAQ</a>
                </nav>
            </div>
        </aside>

        <main class="min-w-0">
            @yield('content')
        </main>
    </div>

    <footer class="mt-10 border-t border-line bg-surface-deep/70 py-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 text-xs text-faint">
            <p>FreeNetly Billing — license sales for the FreeNetly Web Control Panel</p>
            <nav class="flex flex-wrap gap-5">
                <a href="{{ route('pricing') }}" class="transition hover:text-body-strong">Pricing</a>
                <a href="{{ route('faq') }}" class="transition hover:text-body-strong">FAQ</a>
                <a href="{{ route('contact') }}" class="transition hover:text-body-strong">Contact</a>
                <a href="{{ route('terms') }}" class="transition hover:text-body-strong">Terms</a>
                <a href="{{ route('privacy') }}" class="transition hover:text-body-strong">Privacy</a>
            </nav>
        </div>
    </footer>
</body>
</html>
