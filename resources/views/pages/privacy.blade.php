@extends('layouts.app')

@section('title', 'Privacy Policy — FreeNetly')
@section('description', 'How FreeNetly collects, uses and protects your personal data for orders, licenses and accounts.')

@section('content')
    <div class="max-w-3xl">
        <h1 class="text-3xl font-bold">Privacy Policy</h1>
        <p class="mt-2 text-sm text-faint">Last update: {{ date('F Y') }}</p>

        <div class="mt-8 space-y-8 text-sm leading-relaxed text-body">
            <section>
                <h2 class="text-lg font-semibold text-heading">1. What we collect</h2>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li>Your name and email address, from orders and account sign-up.</li>
                    <li>Your license keys, the server IPs you activate, and when they are checked.</li>
                    <li>Your order and payment status. Polar handles the payment card data.</li>
                    <li>Your password, stored only as a one-way hash. We cannot read it.</li>
                    <li>Basic log data, such as IP address and request time, to keep the site safe.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">2. How we use it</h2>
                <p class="mt-2">We use this data to run your account, issue and validate licenses, keep server IP limits, answer support requests and prevent abuse.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">3. Who we share it with</h2>
                <p class="mt-2">Polar (polar.sh) receives the details needed for checkout, invoices and payment status. We do not sell your data. We share data only if the law requires it.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">4. How long we keep it</h2>
                <p class="mt-2">We keep order and license records while the license is active and after that as needed for tax and legal records. Account data stays until you ask us to delete it.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">5. Your choices</h2>
                <p class="mt-2">You can ask to see, correct or delete your personal data. Contact us from the email on your account. Some order records may need to stay for legal reasons.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">6. Contact</h2>
                <p class="mt-2">Privacy questions? <a href="{{ route('contact') }}" class="text-accent underline">Contact us</a>.</p>
            </section>
        </div>
    </div>
@endsection
