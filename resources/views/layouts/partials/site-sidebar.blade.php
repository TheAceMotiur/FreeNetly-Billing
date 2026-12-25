@php
    $siteLinks = [
        ['home', 'Home', 'home', 'home'],
        ['pricing', 'Pricing', ['pricing', 'checkout.*'], 'credit-card'],
        ['docs.index', 'Documentation', 'docs.*', 'book-open'],
        ['faq', 'FAQ', 'faq', 'question-mark-circle'],
        ['forum.index', 'Forum', 'forum.*', 'chat'],
        ['licenses.index', 'My License', 'licenses.*', 'key'],
    ];
@endphp

<aside id="site-sidebar" data-sidebar class="site-sidebar fixed inset-y-0 left-0 z-50 flex w-72 max-w-[88vw] flex-col border-r border-line bg-surface lg:w-64" aria-label="Site navigation">
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-line px-4">
        <a href="{{ route('home') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent">
            <x-logo />
        </a>
        <button type="button" data-sidebar-close class="theme-toggle lg:hidden" aria-label="Close navigation menu">
            <x-icon name="x-mark" class="h-[18px] w-[18px]" />
        </button>
    </div>

    <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4 text-sm">
        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-faint">Menu</p>
        @foreach ($siteLinks as [$route, $label, $active, $icon])
            <a href="{{ route($route) }}" class="side-link {{ request()->routeIs($active) ? 'side-link-active' : '' }}">
                <x-icon :name="$icon" class="h-4 w-4 shrink-0" /> {{ $label }}
            </a>
        @endforeach

        @auth
            <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-wider text-faint">Account</p>
            <a href="{{ route('account.index') }}" class="side-link {{ request()->routeIs('account.index') ? 'side-link-active' : '' }}">
                <x-icon name="squares" class="h-4 w-4 shrink-0" /> Overview
            </a>
            <a href="{{ route('account.licenses') }}" class="side-link">
                <x-icon name="key" class="h-4 w-4 shrink-0" /> My licenses
            </a>
            <a href="{{ route('account.orders') }}" class="side-link">
                <x-icon name="receipt-percent" class="h-4 w-4 shrink-0" /> My orders
            </a>
            <a href="{{ route('account.tickets.index') }}" class="side-link">
                <x-icon name="lifebuoy" class="h-4 w-4 shrink-0" /> Support tickets
            </a>
            @if (auth()->user()->is_admin)
                <a href="{{ route('admin.dashboard') }}" class="side-link">
                    <x-icon name="shield-check" class="h-4 w-4 shrink-0" /> Admin panel
                </a>
            @endif
        @endauth

        <p class="px-3 pb-2 pt-5 text-[11px] font-semibold uppercase tracking-wider text-faint">Support</p>
        <a href="{{ route('contact') }}" class="side-link {{ request()->routeIs('contact') ? 'side-link-active' : '' }}">
            <x-icon name="envelope" class="h-4 w-4 shrink-0" /> Contact support
        </a>
        <a href="{{ route('terms') }}" class="side-link {{ request()->routeIs('terms') ? 'side-link-active' : '' }}">
            <x-icon name="document-text" class="h-4 w-4 shrink-0" /> Terms of Service
        </a>
    </nav>

    <div class="shrink-0 border-t border-line p-3">
        <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface-deep px-3 py-2">
            <span class="text-xs font-medium text-muted">Appearance</span>
            <x-theme-toggle />
        </div>

        @auth
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm w-full">
                    <x-icon name="arrow-left-end" class="h-4 w-4" /> Log out
                </button>
            </form>
        @endauth
    </div>
</aside>

<div data-sidebar-backdrop class="sidebar-backdrop fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>
