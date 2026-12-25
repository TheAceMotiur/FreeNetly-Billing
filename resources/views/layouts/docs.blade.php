<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head')
</head>
<body class="app-bg min-h-screen text-body antialiased">
    @include('layouts.partials.site-header', ['showMenu' => false, 'showDesktopLogo' => true, 'pageTitle' => 'Documentation'])

    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[230px_1fr] lg:px-8">
        <aside>
            <div class="card p-4">
                <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted">
                    <x-icon name="book-open" class="h-4 w-4 text-accent" /> Documentation
                </p>
                <nav class="mt-3 space-y-0.5 text-sm">
                    <a href="{{ route('docs.index') }}" class="side-link {{ request()->routeIs('docs.index') ? 'side-link-active' : '' }}"><x-icon name="squares" class="h-4 w-4 shrink-0" /> Overview</a>
                    @foreach (\App\Http\Controllers\DocsController::PAGES as $slug => $label)
                        <a href="{{ route('docs.show', $slug) }}" class="side-link {{ request()->routeIs('docs.show') && request()->route('page') === $slug ? 'side-link-active' : '' }}">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('faq') }}" class="side-link {{ request()->routeIs('faq') ? 'side-link-active' : '' }}"><x-icon name="question-mark-circle" class="h-4 w-4 shrink-0" /> Full FAQ</a>
                </nav>

                <div class="lg:hidden">
                <p class="mt-4 flex items-center gap-2 border-t border-line pt-4 text-xs font-semibold uppercase tracking-wider text-muted">
                    <x-icon name="squares" class="h-4 w-4 text-accent" /> FreeNetly
                </p>
                <nav class="mt-3 space-y-0.5 text-sm">
                    <a href="{{ route('home') }}" class="side-link"><x-icon name="home" class="h-4 w-4 shrink-0" /> Home</a>
                    <a href="{{ route('pricing') }}" class="side-link"><x-icon name="credit-card" class="h-4 w-4 shrink-0" /> Pricing</a>
                    <a href="{{ route('forum.index') }}" class="side-link"><x-icon name="chat" class="h-4 w-4 shrink-0" /> Forum</a>
                    <a href="{{ route('licenses.index') }}" class="side-link"><x-icon name="key" class="h-4 w-4 shrink-0" /> My License</a>
                    <a href="{{ route('contact') }}" class="side-link"><x-icon name="envelope" class="h-4 w-4 shrink-0" /> Contact</a>
                </nav>

                <div class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-deep px-3 py-2">
                    <span class="text-xs font-medium text-muted">Appearance</span>
                    <x-theme-toggle />
                </div>
                </div>
            </div>
        </aside>

        <main class="min-w-0">
            @yield('content')
        </main>
    </div>

    <footer class="mt-10 border-t border-line bg-surface-deep/70 py-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 text-xs text-faint sm:px-6 lg:px-8">
            <p>FreeNetly — Web control panel for Debian and Ubuntu servers</p>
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
