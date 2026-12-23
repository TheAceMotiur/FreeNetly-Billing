@extends('layouts.app')

@section('title', 'Contact — FreeNetly Billing')

@section('content')
    <div class="max-w-3xl">
        <h1 class="text-3xl font-bold">Contact</h1>
        <p class="mt-3 text-slate-400">Need help with an order, a license or your account? Send us a message.</p>

        <div class="mt-8 grid gap-5 sm:grid-cols-2">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold">Email support</h2>
                <p class="mt-2 text-sm text-slate-400">Send your order number and a short note about the problem.</p>
                <p class="mt-3 text-sm">
                    <a href="mailto:{{ $supportEmail }}" class="text-sky-400 hover:underline">{{ $supportEmail }}</a>
                </p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h2 class="font-semibold">Check your order first</h2>
                <p class="mt-2 text-sm text-slate-400">Open your order page or account. Your order number and license key show there.</p>
                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                    <a href="{{ route('account.index') }}" class="text-sky-400 hover:underline">My account</a>
                    <a href="{{ route('licenses.index') }}" class="text-sky-400 hover:underline">My License</a>
                </div>
            </div>
        </div>

        <div class="mt-6 rounded-xl border border-slate-800 bg-slate-900 p-5">
            <h2 class="font-semibold">Find the answer now</h2>
            <p class="mt-2 text-sm text-slate-400">Most questions have a short answer in these pages.</p>
            <div class="mt-4 flex flex-wrap gap-3 text-sm">
                <a href="{{ route('faq') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">FAQ</a>
                <a href="{{ route('docs.show', 'install') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">Install guide</a>
                <a href="{{ route('docs.show', 'activation') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">Activation guide</a>
                <a href="{{ route('refund') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">Refund Policy</a>
            </div>
        </div>

        <p class="mt-6 text-sm text-slate-400">
            For billing questions, you can also reply to the invoice email from Polar (polar.sh).
        </p>
    </div>
@endsection
