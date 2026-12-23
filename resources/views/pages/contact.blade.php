@extends('layouts.app')

@section('title', 'Contact — FreeNetly Billing')

@section('content')
    <div class="max-w-3xl">
        <p class="eyebrow"><x-icon name="envelope" class="h-3.5 w-3.5" /> Support</p>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-white">Contact</h1>
        <p class="mt-3 text-slate-400">Need help with an order, a license or your account? Send us a message.</p>

        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            <div class="card p-5">
                <span class="icon-tile"><x-icon name="envelope" class="h-5 w-5" /></span>
                <h2 class="mt-4 font-semibold text-white">Email support</h2>
                <p class="mt-2 text-sm text-slate-400">Send your order number and a short note about the problem.</p>
                <p class="mt-3 text-sm">
                    <a href="mailto:{{ $supportEmail }}" class="link">{{ $supportEmail }}</a>
                </p>
            </div>
            <div class="card p-5">
                <span class="icon-tile"><x-icon name="magnifying-glass" class="h-5 w-5" /></span>
                <h2 class="mt-4 font-semibold text-white">Check your order first</h2>
                <p class="mt-2 text-sm text-slate-400">Open your order page or account. Your order number and license key show there.</p>
                <div class="mt-3 flex flex-wrap gap-4 text-sm">
                    <a href="{{ route('account.index') }}" class="link">My account</a>
                    <a href="{{ route('licenses.index') }}" class="link">My License</a>
                </div>
            </div>
        </div>

        <div class="card mt-6 p-5">
            <h2 class="flex items-center gap-2 font-semibold text-white"><x-icon name="lifebuoy" class="h-5 w-5 text-sky-400" /> Find the answer now</h2>
            <p class="mt-2 text-sm text-slate-400">Most questions have a short answer in these pages.</p>
            <div class="mt-4 flex flex-wrap gap-3 text-sm">
                <a href="{{ route('faq') }}" class="btn btn-secondary btn-sm"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                <a href="{{ route('docs.show', 'install') }}" class="btn btn-secondary btn-sm"><x-icon name="book-open" class="h-4 w-4" /> Install guide</a>
                <a href="{{ route('docs.show', 'activation') }}" class="btn btn-secondary btn-sm"><x-icon name="key" class="h-4 w-4" /> Activation guide</a>
                <a href="{{ route('refund') }}" class="btn btn-secondary btn-sm"><x-icon name="receipt-percent" class="h-4 w-4" /> Refund Policy</a>
            </div>
        </div>

        <p class="mt-6 text-sm text-slate-400">
            For billing questions, you can also reply to the invoice email from Polar (polar.sh).
        </p>
    </div>
@endsection
