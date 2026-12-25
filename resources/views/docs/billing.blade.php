@extends('layouts.docs')

@section('title', 'Payments and Polar — FreeNetly Docs')
@section('description', 'How FreeNetly processes orders and payments through Polar, and how to configure Polar for your store.')

@section('content')
    <h1 class="text-3xl font-bold">Payments and Polar</h1>
    <p class="mt-3 text-muted">
        This website runs on Laravel and MySQL. Customers purchase FreeNetly licenses here, and Polar (polar.sh) processes every payment.
    </p>

    <h2 class="mt-8 text-xl font-semibold">How a purchase works</h2>
    <ol class="mt-3 list-inside list-decimal space-y-1 text-sm text-body">
        <li>The customer picks a plan on <a href="{{ route('pricing') }}" class="text-accent underline">Pricing</a> and enters name and email.</li>
        <li>An order is created in the status <code class="font-mono">pending</code>.</li>
        <li>The customer pays on Polar checkout. The order number is stored in Polar metadata.</li>
        <li>Polar sends the <code class="font-mono">order.paid</code> webhook to <code class="font-mono">/webhooks/polar</code>.</li>
        <li>The order becomes <code class="font-mono">paid</code> and a license key is issued. The key shows on the order page.</li>
    </ol>
    <p class="mt-2 text-sm text-body">
        Renewal payments for a subscription add one billing period to the license. When Polar sends <code class="font-mono">subscription.revoked</code>, the license is revoked.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Set up Polar</h2>
    <ol class="mt-3 list-inside list-decimal space-y-2 text-sm text-body">
        <li>Create a Polar account and organization. Use Sandbox for tests and Live for real payments.</li>
        <li>Create one Polar product for each plan and billing cycle you sell in each environment you use. Set the price to match the plan price.</li>
        <li>Create an Organization Access Token in Polar for each environment (Settings → Developers → Organization Access Tokens).</li>
        <li>Create a webhook endpoint in each Polar environment you use:
            <ul class="mt-1 list-inside list-disc text-muted">
                <li>URL: <span class="font-mono">{{ route('webhooks.polar') }}</span></li>
                <li>Format: Raw</li>
                <li>Events: <span class="font-mono">order.paid</span>, <span class="font-mono">order.refunded</span>, <span class="font-mono">refund.updated</span>, <span class="font-mono">subscription.updated</span>, <span class="font-mono">subscription.canceled</span>, <span class="font-mono">subscription.uncanceled</span>, <span class="font-mono">subscription.revoked</span></li>
            </ul>
        </li>
        <li>Open @if (auth()->user()?->is_admin)<a href="{{ route('admin.login') }}" class="text-accent underline">Admin → Settings</a>@else<strong>Admin → Settings</strong>@endif and save:
            <ul class="mt-1 list-inside list-disc text-muted">
                <li>Payment gateway: Polar Sandbox or Polar Live</li>
                <li>Sandbox access token and webhook secret</li>
                <li>Live access token and webhook secret</li>
            </ul>
        </li>
        <li>Open <strong>Admin → Plans → Edit</strong> and paste the Polar product ID for each cycle.</li>
    </ol>

    <h2 class="mt-8 text-xl font-semibold">Sandbox and live</h2>
    <p class="mt-2 text-sm text-body">
        Set the gateway to <strong>Polar Sandbox</strong> to test with test payments. Set it to <strong>Polar Live</strong> to take real payments. Polar is the only payment method.
    </p>

    <h2 class="mt-8 text-xl font-semibold">Order statuses</h2>
    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-body">
        <li><code class="font-mono">pending</code> — the order is created and waits for payment.</li>
        <li><code class="font-mono">paid</code> — payment is confirmed and the license is issued.</li>
        <li><code class="font-mono">cancelled</code> — an admin cancelled the order.</li>
    </ul>

    <h2 class="mt-8 text-xl font-semibold">Admin panel</h2>
    <p class="mt-2 text-sm text-body">
        Open <code class="font-mono">/admin</code>. Only users with <code class="font-mono">is_admin</code> can log in. From there you manage orders, licenses (issue, change IP, extend, revoke), plans, users and settings.
    </p>
@endsection
