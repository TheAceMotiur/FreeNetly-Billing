@extends('layouts.app')

@section('title', 'Contact Support — FreeNetly')
@section('description', 'Contact FreeNetly support for help with a license, an order, server IP activation or your customer account.')

@section('content')
    <div class="max-w-3xl">
        <p class="eyebrow"><x-icon name="envelope" class="h-3.5 w-3.5" /> Support</p>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-heading">Contact support</h1>
        <p class="mt-3 text-muted">Need help with an order, a license or your account? Open a support ticket and we will get back to you.</p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            @auth
                <a href="{{ route('account.tickets.create') }}" class="btn btn-primary"><x-icon name="lifebuoy" class="h-4 w-4" /> Open a support ticket</a>
                <a href="{{ route('account.tickets.index') }}" class="link text-sm">View my tickets</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary"><x-icon name="lifebuoy" class="h-4 w-4" /> Log in to open a ticket</a>
            @endauth
        </div>

        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            <div class="card p-5">
                <span class="icon-tile"><x-icon name="envelope" class="h-5 w-5" /></span>
                <h2 class="mt-4 font-semibold text-heading">Email support</h2>
                <p class="mt-2 text-sm text-muted">Include your order number and a short description of the issue.</p>
                <p class="mt-3 text-sm">
                    <a href="mailto:{{ $supportEmail }}" class="link">{{ $supportEmail }}</a>
                </p>
            </div>
            <div class="card p-5">
                <span class="icon-tile"><x-icon name="magnifying-glass" class="h-5 w-5" /></span>
                <h2 class="mt-4 font-semibold text-heading">Check your order first</h2>
                <p class="mt-2 text-sm text-muted">Open your order page or account to find your order number and license key.</p>
                <div class="mt-3 flex flex-wrap gap-4 text-sm">
                    <a href="{{ route('account.index') }}" class="link">My account</a>
                    <a href="{{ route('licenses.index') }}" class="link">My License</a>
                </div>
            </div>
        </div>

        <div class="card mt-6 p-5">
            <h2 class="flex items-center gap-2 font-semibold text-heading"><x-icon name="lifebuoy" class="h-5 w-5 text-accent" /> Find an answer now</h2>
            <p class="mt-2 text-sm text-muted">Most questions are covered in these pages.</p>
            <div class="mt-4 flex flex-wrap gap-3 text-sm">
                <a href="{{ route('faq') }}" class="btn btn-secondary btn-sm"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                <a href="{{ route('docs.show', 'install') }}" class="btn btn-secondary btn-sm"><x-icon name="book-open" class="h-4 w-4" /> Install guide</a>
                <a href="{{ route('docs.show', 'activation') }}" class="btn btn-secondary btn-sm"><x-icon name="key" class="h-4 w-4" /> Activation guide</a>
                <a href="{{ route('refund') }}" class="btn btn-secondary btn-sm"><x-icon name="receipt-percent" class="h-4 w-4" /> Refund Policy</a>
            </div>
        </div>

        <p class="mt-6 text-sm text-muted">
            For questions about a payment or invoice, you can also reply to the invoice email from Polar (polar.sh).
        </p>
    </div>
@endsection
