@extends('layouts.app')

@section('title', 'Terms of Service — FreeNetly')
@section('description', 'Terms of Service for FreeNetly licenses, payments, server use and account management.')

@section('content')
    <div class="max-w-3xl">
        <h1 class="text-3xl font-bold">Terms of Service</h1>
        <p class="mt-2 text-sm text-faint">Last update: {{ date('F Y') }}</p>

        <div class="mt-8 space-y-8 text-sm leading-relaxed text-body">
            <section>
                <h2 class="text-lg font-semibold text-heading">1. These terms</h2>
                <p class="mt-2">These terms cover your use of this website and the FreeNetly license keys you buy here. When you buy a license, you agree to these terms.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">2. Licenses</h2>
                <p class="mt-2">A license key lets you use the FreeNetly control panel on the number of server IPs in your plan. The Free plan is for your own server only. The Pro plan adds five server IPs, API access and priority support.</p>
                <p class="mt-2">Do not share, resell or publish your license key. Do not try to bypass the license check or the IP limit. We can revoke a key that breaks these terms or is used for abuse.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">3. Your server and data</h2>
                <p class="mt-2">You control your server and the data on it. We do not access your server. You must keep your server and panel secure, and keep backups of your data.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">4. Payments</h2>
                <p class="mt-2">Polar (polar.sh) handles payments and invoices as the merchant of record. Prices and billing cycles show on the Pricing page before you pay. Subscriptions renew until you cancel them.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">5. Service changes</h2>
                <p class="mt-2">We can change, pause or stop parts of the service. We can change these terms. When we make a large change, we update the date at the top of this page.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">6. No warranty and limit of liability</h2>
                <p class="mt-2">The service is provided "as is". We do not promise that it will always be free of errors or downtime. To the extent the law allows, we are not liable for lost data, lost profit or indirect damage.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-heading">7. Contact</h2>
                <p class="mt-2">Questions about these terms? <a href="{{ route('contact') }}" class="text-accent underline">Contact us</a>.</p>
            </section>
        </div>
    </div>
@endsection
