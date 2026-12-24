@extends('layouts.docs')

@section('title', 'FreeNetly Docs — Installation, Activation and License API')
@section('description', 'Read the FreeNetly documentation. Learn how to install the web control panel on Debian or Ubuntu, activate a license key on your server IP and use the License API.')

@section('content')
    <h1 class="text-3xl font-bold">FreeNetly docs</h1>
    <p class="mt-3 text-muted">
        FreeNetly is a web control panel for Debian and Ubuntu servers. It brings Apache websites, MariaDB databases, email, DNS, FTP and backups into one dashboard. This website is the home of FreeNetly licenses: compare plans, activate a key on your server and manage everything from your account.
    </p>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('docs.show', 'install') }}" class="rounded-xl border border-line bg-surface p-5 hover:border-accent">
            <h2 class="font-semibold">Install the panel</h2>
            <p class="mt-1 text-sm text-muted">Install FreeNetly on a fresh Debian or Ubuntu server and open the panel.</p>
        </a>
        <a href="{{ route('docs.show', 'activation') }}" class="rounded-xl border border-line bg-surface p-5 hover:border-accent">
            <h2 class="font-semibold">Activate a license</h2>
            <p class="mt-1 text-sm text-muted">Bind a license key to your server IP, and change the IP when you move servers.</p>
        </a>
        <a href="{{ route('docs.show', 'api') }}" class="rounded-xl border border-line bg-surface p-5 hover:border-accent">
            <h2 class="font-semibold">License API</h2>
            <p class="mt-1 text-sm text-muted">Activate, validate and deactivate a server IP from the control panel.</p>
        </a>
        <a href="{{ route('docs.show', 'billing') }}" class="rounded-xl border border-line bg-surface p-5 hover:border-accent">
            <h2 class="font-semibold">Payments and Polar</h2>
            <p class="mt-1 text-sm text-muted">How checkout, payment and license delivery work, and how to set up Polar.</p>
        </a>
        <a href="{{ route('docs.show', 'faq') }}" class="rounded-xl border border-line bg-surface p-5 hover:border-accent">
            <h2 class="font-semibold">FAQ</h2>
            <p class="mt-1 text-sm text-muted">Short answers about plans, IP changes, expiry and refunds.</p>
        </a>
        <a href="{{ route('pricing') }}" class="rounded-xl border border-line bg-surface p-5 hover:border-accent">
            <h2 class="font-semibold">Pricing</h2>
            <p class="mt-1 text-sm text-muted">See plans, server IP limits and prices.</p>
        </a>
    </div>
@endsection
