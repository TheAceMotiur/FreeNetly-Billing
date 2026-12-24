@extends('layouts.app')

@section('title', 'FAQ — FreeNetly Billing')
@section('description', 'Answers about FreeNetly plans, licenses, server IPs, payments and your account.')

@section('content')
    <div class="max-w-3xl">
        <p class="eyebrow"><x-icon name="question-mark-circle" class="h-3.5 w-3.5" /> FAQ</p>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-heading sm:text-4xl">Frequently asked questions</h1>
        <p class="mt-3 text-muted">Short answers about plans, licenses, server IPs, payments and your account.</p>
    </div>

    <div class="mt-8 flex flex-wrap gap-2 text-sm">
        <a href="#plans" class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 font-medium text-body transition hover:border-accent/60 hover:text-heading"><x-icon name="tag" class="h-4 w-4 text-accent" /> Plans</a>
        <a href="#licenses" class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 font-medium text-body transition hover:border-accent/60 hover:text-heading"><x-icon name="key" class="h-4 w-4 text-accent" /> Licenses and servers</a>
        <a href="#payments" class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 font-medium text-body transition hover:border-accent/60 hover:text-heading"><x-icon name="credit-card" class="h-4 w-4 text-accent" /> Payments and refunds</a>
        <a href="#account" class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3.5 py-1.5 font-medium text-body transition hover:border-accent/60 hover:text-heading"><x-icon name="user-circle" class="h-4 w-4 text-accent" /> Account</a>
    </div>

    <section id="plans" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="flex items-center gap-2 text-xl font-bold text-heading"><x-icon name="tag" class="h-5 w-5 text-accent" /> Plans</h2>
        <div class="mt-4 space-y-4">
            <div class="card p-5">
                <h3 class="font-semibold text-heading">What plans can I buy?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Free is for your own server. It covers 1 server IP and has no API or reseller access. Pro costs $20 a month or $216 a year (10% off). Pro covers 5 server IPs and adds API access and the reseller system.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">How many servers can I use one license on?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Each plan has an IP limit (max IPs). Free covers 1 server IP. Pro covers 5 server IPs. See the <a href="{{ route('pricing') }}" class="link">Pricing</a> page for details.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Can I upgrade from Free to Pro?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Yes. Buy a Pro plan on the Pricing page. If you need help with the old Free license, contact support with both license keys.</p>
            </div>
        </div>
    </section>

    <section id="licenses" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="flex items-center gap-2 text-xl font-bold text-heading"><x-icon name="key" class="h-5 w-5 text-accent" /> Licenses and servers</h2>
        <div class="mt-4 space-y-4">
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Where do I find my license key?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">The key shows on your order page after payment. Keep the order link. You can also find all your keys in <a href="{{ route('account.index') }}" class="link">your account</a>, or use <a href="{{ route('licenses.index') }}" class="link">My License</a> with your key and email.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">I moved to a new server. What do I do?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Open <a href="{{ route('licenses.index') }}" class="link">My License</a>, enter your key and email, then use <strong>Change IP</strong> on the old IP. Enter the new server IP. The old IP stops working at the next check and the new IP works at once.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">What happens when my license expires?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">The license check returns <code class="rounded bg-chip px-1.5 py-0.5 font-mono text-xs text-accent">valid: false</code> with reason <code class="rounded bg-chip px-1.5 py-0.5 font-mono text-xs text-accent">expired</code>. After you renew, a renewal payment adds one billing period, or an admin can extend the license.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Can I use a license without internet?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">No. The FreeNetly panel must reach this billing app to validate its license.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Is my license key secret?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Yes. Do not share it. Anyone with your key and email can view the license on the My License page. Only an admin can revoke a key.</p>
            </div>
        </div>
    </section>

    <section id="payments" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="flex items-center gap-2 text-xl font-bold text-heading"><x-icon name="credit-card" class="h-5 w-5 text-accent" /> Payments and refunds</h2>
        <div class="mt-4 space-y-4">
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Who handles payments and invoices?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Polar (polar.sh) is the merchant of record. Polar handles the payment and the invoice for each order.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Can I get a refund?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Read the <a href="{{ route('refund') }}" class="link">Refund Policy</a>. To ask for a refund, contact <a href="{{ route('contact') }}" class="link">support</a> with your order number.</p>
            </div>
        </div>
    </section>

    <section id="account" class="mt-10 max-w-3xl scroll-mt-24">
        <h2 class="flex items-center gap-2 text-xl font-bold text-heading"><x-icon name="user-circle" class="h-5 w-5 text-accent" /> Account</h2>
        <div class="mt-4 space-y-4">
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Do I need an account to buy a license?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">No. You can buy with your email. An account helps you see all your licenses and orders in one place.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">Why do I not see my order in my account?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Your account matches orders by email. Use the same email as your order. If the email is different, contact support with your order number.</p>
            </div>
            <div class="card p-5">
                <h3 class="font-semibold text-heading">I forgot my password. What now?</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Password reset by email is not ready yet. Contact support from the email on your account, and we will help you get back in.</p>
            </div>
        </div>
    </section>

    <div class="card mt-10 flex max-w-3xl flex-wrap items-center justify-between gap-4 border-accent/20 bg-accent-bg/5 p-5 text-sm text-body">
        <p class="flex items-start gap-2">
            <x-icon name="lifebuoy" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
            <span>Need more detail? Read the <a href="{{ route('docs.show', 'activation') }}" class="link">activation guide</a>, the <a href="{{ route('docs.show', 'install') }}" class="link">install guide</a>, or <a href="{{ route('contact') }}" class="link">contact support</a>.</span>
        </p>
    </div>
@endsection
