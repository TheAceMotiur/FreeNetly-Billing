@extends('layouts.docs')

@section('title', 'Docs overview')

@section('content')
    <h1 class="text-3xl font-bold">FreeNetly docs</h1>
    <p class="mt-3 text-slate-400">
        FreeNetly is a web control panel for Debian and Ubuntu servers. It manages Apache websites, MariaDB databases, email, DNS, FTP and backups from one page. This site sells licenses for it.
    </p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('docs.show', 'install') }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5 hover:border-sky-600">
            <h2 class="font-semibold">Install the panel</h2>
            <p class="mt-1 text-sm text-slate-400">Install FreeNetly on a fresh Debian or Ubuntu server and open the panel.</p>
        </a>
        <a href="{{ route('docs.show', 'activation') }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5 hover:border-sky-600">
            <h2 class="font-semibold">Activate a license</h2>
            <p class="mt-1 text-sm text-slate-400">Bind a license key to your server IP, and change the IP when you move servers.</p>
        </a>
        <a href="{{ route('docs.show', 'api') }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5 hover:border-sky-600">
            <h2 class="font-semibold">License API</h2>
            <p class="mt-1 text-sm text-slate-400">Activate, validate and deactivate a server IP from the control panel.</p>
        </a>
        <a href="{{ route('docs.show', 'billing') }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5 hover:border-sky-600">
            <h2 class="font-semibold">Billing and Polar</h2>
            <p class="mt-1 text-sm text-slate-400">How checkout, payment and license issue work, and how to set up Polar.</p>
        </a>
        <a href="{{ route('docs.show', 'faq') }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5 hover:border-sky-600">
            <h2 class="font-semibold">FAQ</h2>
            <p class="mt-1 text-sm text-slate-400">Short answers about plans, IP changes, expiry and refunds.</p>
        </a>
        <a href="{{ route('pricing') }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5 hover:border-sky-600">
            <h2 class="font-semibold">Pricing</h2>
            <p class="mt-1 text-sm text-slate-400">See plans, server IP limits and prices.</p>
        </a>
    </div>
@endsection
