@extends('layouts.docs')

@section('title', 'FAQ — FreeNetly Docs')
@section('description', 'Answers to common questions about FreeNetly licenses, server IPs, expiry and payments.')

@section('content')
    <h1 class="text-3xl font-bold">FAQ</h1>

    <div class="mt-8 space-y-5">
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">How many servers can I use one license on?</h2>
            <p class="mt-2 text-sm text-muted">Each plan has an IP limit (max IPs). Free covers 1 server IP and is for your own server. Pro covers 5 server IPs and adds API access and the reseller system, so you can sell hosting. Pro costs $20 a month, or $216 a year (10% off). You can see the limit on the <a href="{{ route('pricing') }}" class="text-accent underline">Pricing</a> page.</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">I moved to a new server. What do I do?</h2>
            <p class="mt-2 text-sm text-muted">Open <a href="{{ route('licenses.index') }}" class="text-accent underline">My License</a>, enter your key and email, then use <strong>Change IP</strong> on the old IP. Enter the new server IP. The old IP stops working at the next check and the new IP works at once.</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">Where do I find my license key?</h2>
            <p class="mt-2 text-sm text-muted">The key shows on your order page after payment. Keep the order link. You can also find it through <a href="{{ route('licenses.index') }}" class="text-accent underline">My License</a> with your key and email.</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">What happens when my license expires?</h2>
            <p class="mt-2 text-sm text-muted">The license check returns <code class="font-mono">valid: false</code> with reason <code class="font-mono">expired</code>. After you renew, an admin can extend the license or a renewal payment adds one billing period.</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">Can I use a license without internet?</h2>
            <p class="mt-2 text-sm text-muted">No. The FreeNetly panel must reach this website to validate its license.</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">Is my license key secret?</h2>
            <p class="mt-2 text-sm text-muted">Yes. Do not share it. Anyone with your key and email can view the license on the My License page. Only an admin can revoke a key.</p>
        </div>
        <div class="rounded-xl border border-line bg-surface p-5">
            <h2 class="font-semibold">Who handles payments and invoices?</h2>
            <p class="mt-2 text-sm text-muted">Polar (polar.sh) is the merchant of record. Polar handles the payment and the invoice for each order.</p>
        </div>
    </div>

    <div class="mt-8 rounded-lg border border-accent/30 bg-accent/10/60 p-4 text-sm text-body">
        Need more detail? Read the <a href="{{ route('docs.show', 'activation') }}" class="text-accent underline">activation guide</a> or the <a href="{{ route('docs.show', 'api') }}" class="text-accent underline">License API</a>.
    </div>
@endsection
