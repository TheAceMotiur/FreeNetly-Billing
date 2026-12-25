@php
    $showMenu = $showMenu ?? true;
    $showDesktopLogo = $showDesktopLogo ?? false;
    $headerNav = [
        ['home', 'Home', 'home'],
        ['pricing', 'Pricing', ['pricing', 'checkout.*']],
        ['docs.index', 'Docs', 'docs.*'],
        ['faq', 'FAQ', 'faq'],
        ['forum.index', 'Forum', 'forum.*'],
        ['licenses.index', 'My License', 'licenses.*'],
    ];
@endphp

<header class="sticky top-0 z-30 border-b border-line bg-header backdrop-blur-xl">
    <div class="flex h-16 items-center justify-between gap-3 px-3 sm:px-6 lg:px-6 xl:px-8">
        <div class="flex min-w-0 items-center gap-1.5 sm:gap-2 lg:gap-5">
            @if ($showMenu)
                <button type="button" data-sidebar-open class="theme-toggle lg:hidden" aria-controls="site-sidebar" aria-expanded="false" aria-label="Open navigation menu">
                    <x-icon name="menu" class="h-[18px] w-[18px]" />
                </button>
                <a href="{{ route('home') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent lg:hidden" aria-label="FreeNetly home">
                    <x-logo :compact="true" />
                </a>
                <a href="{{ route('home') }}" class="hidden rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent lg:inline-flex" aria-label="FreeNetly home">
                    <x-logo />
                </a>
            @else
                <a href="{{ route('home') }}" class="rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent sm:hidden" aria-label="FreeNetly home">
                    <x-logo :compact="true" />
                </a>
                <a href="{{ route('home') }}" class="hidden rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent sm:inline-flex" aria-label="FreeNetly home">
                    <x-logo />
                </a>
            @endif

            <nav class="hidden items-center gap-0.5 text-sm lg:flex" aria-label="Main navigation">
                @foreach ($headerNav as [$route, $label, $active])
                    <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($active) ? 'nav-link-active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            <span class="hidden lg:inline-flex">
                <x-theme-toggle />
            </span>

            @auth
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost btn-sm">
                        <x-icon name="shield-check" class="h-4 w-4" /><span class="hidden sm:inline">Admin</span>
                    </a>
                @endif
                <a href="{{ route('account.index') }}" class="btn btn-secondary btn-sm">
                    <x-icon name="user-circle" class="h-4 w-4" /> My account
                </a>
            @else
                <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'nav-link-active' : '' }}">Log in</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm {{ request()->routeIs('register') ? 'ring-2 ring-accent/40' : '' }}">
                    <x-icon name="user-plus" class="h-4 w-4 max-sm:hidden" /> Create account
                </a>
            @endauth
        </div>
    </div>
</header>
