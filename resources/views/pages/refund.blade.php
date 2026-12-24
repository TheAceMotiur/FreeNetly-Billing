@extends('layouts.app')

@section('title', 'Refund Policy — FreeNetly')
@section('description', 'FreeNetly refund policy for Pro plan payments, duplicate charges and revoked licenses.')

@section('content')
    <div class="max-w-3xl">
        <h1 class="text-3xl font-bold">Refund Policy</h1>
        <p class="mt-2 text-sm text-faint">Last update: {{ date('F Y') }}</p>

        <div class="mt-8 space-y-8 text-sm leading-relaxed text-body">
            <section>
                <h2 class="text-lg font-semibold text-heading">1. Free plan</h2>
                <p class="mt-2">The Free plan costs $0. There is nothing to refund.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">2. Pro plan</h2>
                <p class="mt-2">If Pro does not work for you, contact us within 14 days of your first payment. Tell us your order number and what went wrong. We will check the issue. If we cannot fix it, we can refund that payment.</p>
                <p class="mt-2">We can also refund a wrong charge or a duplicate payment. Renewal payments are not refunded after the new period starts, unless the law requires it.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">3. Revoked licenses</h2>
                <p class="mt-2">If we revoke a license because it broke the <a href="{{ route('terms') }}" class="text-accent underline">Terms of Service</a>, we do not give a refund.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">4. How refunds are paid</h2>
                <p class="mt-2">Polar (polar.sh) handles payments as the merchant of record. Approved refunds go back to the payment method you used. The time to arrive depends on your bank.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">5. How to ask</h2>
                <p class="mt-2">Use the <a href="{{ route('contact') }}" class="text-accent underline">Contact page</a> and include your order number. You can find it on your order page or in <a href="{{ route('account.index') }}" class="text-accent underline">your account</a>.</p>
            </section>
        </div>
    </div>
@endsection
