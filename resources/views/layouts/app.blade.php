<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head')
</head>
<body class="app-bg min-h-screen text-body antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-surface focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-heading focus:shadow-lg">Skip to content</a>

    @include('layouts.partials.site-sidebar')

    <div class="flex min-h-screen flex-col">
        @include('layouts.partials.site-header')

        <main id="main-content" class="mx-auto w-full max-w-6xl flex-1 px-4 py-10 sm:px-6 lg:px-8">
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
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 text-sm sm:grid-cols-2 lg:grid-cols-4 sm:px-6 lg:px-8">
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
                        <a href="{{ config('billing.producthunt_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="arrow-top-right" class="h-4 w-4" /> Product Hunt</a>
                        <a href="{{ config('billing.trustpilot_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 transition hover:text-accent-strong"><x-icon name="arrow-top-right" class="h-4 w-4" /> Trustpilot</a>
                    </nav>
                </div>
            </div>
            <div class="border-t border-line">
                <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-faint sm:px-6 lg:px-8">© {{ date('Y') }} FreeNetly. All rights reserved.</p>
            </div>
        </footer>
    </div>
</body>
</html>
