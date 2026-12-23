@extends('layouts.app')

@section('title', 'FAQ — FreeNetly Billing')

@section('content')
    <div class="max-w-3xl">
        <h1 class="text-3xl font-bold sm:text-4xl">Frequently asked questions</h1>
        <p class="mt-3 text-slate-400">Short answers about plans, licenses, server IPs, payments and your account.</p>
    </div>

    <div class="mt-8 flex flex-wrap gap-2 text-sm">
        <a href="#plans" class="rounded-full border border-slate-700 px-3 py-1.5 text-slate-300 hover:border-sky-500">Plans</a>
        <a href="#licenses" class="rounded-full border border-slate-700 px-3 py-1.5 text-slate-300 hover:border-sky-500">Licenses and servers</a>
        <a href="#payments" class="rounded-full border border-slate-700 px-3 py-1.5 text-slate-300 hover:border-sky-500">Payments and refunds</a>
        <a href="#account" class="rounded-full border border-slate-700 px-3 py-1.5 text-slate-300 hover:border-sky-500">Account</a>
    </div>

    <section id="plans" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="text-xl font-bold">Plans</h2>
        <div class="mt-4 space-y-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">What plans can I buy?</h3>
                <p class="mt-2 text-sm text-slate-400">Free is for your own server. It covers 1 server IP and has no API or reseller access. Pro costs $20 a month or $216 a year (10% off). Pro covers 5 server IPs and adds API access and the reseller system.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">How many servers can I use one license on?</h3>
                <p class="mt-2 text-sm text-slate-400">Each plan has an IP limit (max IPs). Free covers 1 server IP. Pro covers 5 server IPs. See the <a href="{{ route('pricing') }}" class="text-sky-400 underline">Pricing</a> page for details.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Can I upgrade from Free to Pro?</h3>
                <p class="mt-2 text-sm text-slate-400">Yes. Buy a Pro plan on the Pricing page. If you need help with the old Free license, contact support with both license keys.</p>
            </div>
        </div>
    </section>

    <section id="licenses" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="text-xl font-bold">Licenses and servers</h2>
        <div class="mt-4 space-y-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Where do I find my license key?</h3>
                <p class="mt-2 text-sm text-slate-400">The key shows on your order page after payment. Keep the order link. You can also find all your keys in <a href="{{ route('account.index') }}" class="text-sky-400 underline">your account</a>, or use <a href="{{ route('licenses.index') }}" class="text-sky-400 underline">My License</a> with your key and email.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">I moved to a new server. What do I do?</h3>
                <p class="mt-2 text-sm text-slate-400">Open <a href="{{ route('licenses.index') }}" class="text-sky-400 underline">My License</a>, enter your key and email, then use <strong>Change IP</strong> on the old IP. Enter the new server IP. The old IP stops working at the next check and the new IP works at once.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">What happens when my license expires?</h3>
                <p class="mt-2 text-sm text-slate-400">The license check returns <code class="font-mono">valid: false</code> with reason <code class="font-mono">expired</code>. After you renew, a renewal payment adds one billing period, or an admin can extend the license.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Can I use a license without internet?</h3>
                <p class="mt-2 text-sm text-slate-400">No. The FreeNetly panel must reach this billing app to validate its license.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Is my license key secret?</h3>
                <p class="mt-2 text-sm text-slate-400">Yes. Do not share it. Anyone with your key and email can view the license on the My License page. Only an admin can revoke a key.</p>
            </div>
        </div>
    </section>

    <section id="payments" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="text-xl font-bold">Payments and refunds</h2>
        <div class="mt-4 space-y-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Who handles payments and invoices?</h3>
                <p class="mt-2 text-sm text-slate-400">Polar (polar.sh) is the merchant of record. Polar handles the payment and the invoice for each order.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Can I get a refund?</h3>
                <p class="mt-2 text-sm text-slate-400">Read the <a href="{{ route('refund') }}" class="text-sky-400 underline">Refund Policy</a>. To ask for a refund, contact <a href="{{ route('contact') }}" class="text-sky-400 underline">support</a> with your order number.</p>
            </div>
        </div>
    </section>

    <section id="account" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="text-xl font-bold">Account</h2>
        <div class="mt-4 space-y-4">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Do I need an account to buy a license?</h3>
                <p class="mt-2 text-sm text-slate-400">No. You can buy with your email. An account helps you see all your licenses and orders in one place.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Why do I not see my order in my account?</h3>
                <p class="mt-2 text-sm text-slate-400">Your account matches orders by email. Use the same email as your order. If the email is different, contact support with your order number.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">I forgot my password. What now?</h3>
                <p class="mt-2 text-sm text-slate-400">Password reset by email is not ready yet. Contact support from the email on your account, and we will help you get back in.</p>
            </div>
        </div>
    </section>

    <div class="mt-10 max-w-3xl rounded-lg border border-sky-900 bg-sky-950/60 p-4 text-sm text-slate-300">
        Need more detail? Read the <a href="{{ route('docs.show', 'activation') }}" class="text-sky-300 underline">activation guide</a>, the <a href="{{ route('docs.show', 'install') }}" class="text-sky-300 underline">install guide</a>, or <a href="{{ route('contact') }}" class="text-sky-300 underline">contact support</a>.
    </div>
@endsection
