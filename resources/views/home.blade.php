@extends('layouts.app')

@section('title', 'FreeNetly — Web Control Panel for Debian and Ubuntu servers')

@section('content')
    {{-- Hero --}}
    <section class="grid items-center gap-10 py-4 lg:grid-cols-2 lg:py-8">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-sky-800 bg-sky-950 px-3 py-1 text-xs text-sky-300">
                License billing for FreeNetly
            </p>
            <h1 class="mt-5 text-4xl font-bold leading-tight sm:text-5xl">
                A simple web control panel for your Debian and Ubuntu servers.
            </h1>
            <p class="mt-5 text-lg text-slate-400">
                FreeNetly manages Apache websites, MariaDB databases, email, DNS, FTP and backups from one page. Buy a license here. Activate it on your server IP. Move to a new server and change the IP yourself.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('pricing') }}" class="rounded-lg bg-sky-500 px-5 py-3 font-semibold text-slate-950 hover:bg-sky-400">
                    Buy a license
                </a>
                <a href="{{ route('docs.index') }}" class="rounded-lg border border-slate-700 px-5 py-3 font-semibold text-slate-200 hover:border-slate-500">
                    Read the docs
                </a>
                <a href="{{ route('licenses.index') }}" class="rounded-lg px-5 py-3 text-slate-400 hover:text-white">
                    I have a key →
                </a>
            </div>
            <p class="mt-5 text-sm text-slate-500">
                Already a customer? <a href="{{ route('login') }}" class="text-sky-400 hover:underline">Log in</a> to open your dashboard.
            </p>
        </div>

        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <div class="flex items-center gap-2 border-b border-slate-800 pb-3 text-xs text-slate-400">
                <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                <span class="ml-2 font-mono">Activate license on your server</span>
            </div>
            <pre class="mt-4 overflow-x-auto text-xs leading-relaxed text-slate-300"><code>POST {{ url('/api/v1/licenses/activate') }}
Content-Type: application/json

{
  "license_key": "FNET-XXXX-XXXX-XXXX-XXXX",
  "ip": "203.0.113.10"
}

{
  "activated": true,
  "status": "active",
  "plan": "Pro",
  "max_ips": 5,
  "activated_ips": ["203.0.113.10"],
  "expires_at": "2027-01-18T15:13:53+00:00"
}</code></pre>
        </div>
    </section>

    {{-- Quick facts --}}
    <section class="mt-12 grid gap-4 rounded-xl border border-slate-800 bg-slate-900/60 p-5 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <p class="text-lg font-bold text-sky-400">Free</p>
            <p class="mt-1 text-xs text-slate-400">One server IP for your own server.</p>
        </div>
        <div>
            <p class="text-lg font-bold text-sky-400">$20/month</p>
            <p class="mt-1 text-xs text-slate-400">Pro adds API access and reseller tools.</p>
        </div>
        <div>
            <p class="text-lg font-bold text-sky-400">Save 10%</p>
            <p class="mt-1 text-xs text-slate-400">Pay yearly for Pro at $216.</p>
        </div>
        <div>
            <p class="text-lg font-bold text-sky-400">Polar payments</p>
            <p class="mt-1 text-xs text-slate-400">Secure checkout, invoices and receipts.</p>
        </div>
    </section>

    {{-- Features --}}
    <section class="mt-16">
        <h2 class="text-2xl font-bold">What you get</h2>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">IP-based licenses</h3>
                <p class="mt-2 text-sm text-slate-400">Each license locks to your server IP. One plan can cover several servers.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Change IP from the website</h3>
                <p class="mt-2 text-sm text-slate-400">Moved to a new server? Open My License and change the IP yourself. No support ticket needed.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Your own account dashboard</h3>
                <p class="mt-2 text-sm text-slate-400">Create a free account to see all your licenses and orders in one place.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Pay with Polar</h3>
                <p class="mt-2 text-sm text-slate-400">Checkout, invoices and payments run through Polar (polar.sh). Pay monthly, or pay yearly and save 10%.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">License key in seconds</h3>
                <p class="mt-2 text-sm text-slate-400">After payment, Polar confirms the order and your key shows on the order page right away.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Pro: API access and reseller system</h3>
                <p class="mt-2 text-sm text-slate-400">Free is for your own server. Pro adds the panel API and the reseller system, so you can sell hosting.</p>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="mt-16">
        <h2 class="text-2xl font-bold">How it works</h2>
        <ol class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <li class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <p class="text-sm font-semibold text-sky-400">Step 1</p>
                <p class="mt-2 font-medium">Pick a plan</p>
                <p class="mt-1 text-sm text-slate-400">Choose Free for your own server, or Pro to sell hosting with API access and resellers.</p>
            </li>
            <li class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <p class="text-sm font-semibold text-sky-400">Step 2</p>
                <p class="mt-2 font-medium">Pay on Polar</p>
                <p class="mt-1 text-sm text-slate-400">Enter your name and email, then finish the payment on Polar checkout.</p>
            </li>
            <li class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <p class="text-sm font-semibold text-sky-400">Step 3</p>
                <p class="mt-2 font-medium">Get your key</p>
                <p class="mt-1 text-sm text-slate-400">Your license key appears on the order page. Keep the key and your email safe.</p>
            </li>
            <li class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <p class="text-sm font-semibold text-sky-400">Step 4</p>
                <p class="mt-2 font-medium">Activate on your server</p>
                <p class="mt-1 text-sm text-slate-400">Enter the key in the FreeNetly panel. It binds to your server IP and is ready to use.</p>
            </li>
        </ol>
    </section>

    {{-- Pricing preview --}}
    <section class="mt-16">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold">Plans</h2>
                <p class="mt-1 text-sm text-slate-400">Simple prices. Pick the number of server IPs you need.</p>
            </div>
            <a href="{{ route('pricing') }}" class="text-sm text-sky-400 hover:underline">See all plans →</a>
        </div>

        @if ($plans->isEmpty())
            <p class="mt-6 text-sm text-slate-400">No plans are available right now.</p>
        @else
            <div class="mt-6 grid gap-5 md:grid-cols-2">
                @foreach ($plans as $plan)
                    <div class="flex flex-col rounded-xl border border-slate-800 bg-slate-900 p-6">
                        <h3 class="text-lg font-semibold">{{ $plan->name }}</h3>
                        <p class="mt-1 text-sm text-slate-400">{{ $plan->description }}</p>
                        <p class="mt-4 text-2xl font-bold">
                            @if ((float) $plan->price_monthly <= 0 && (float) $plan->price_yearly <= 0 && $plan->price_lifetime === null)
                                Free
                            @elseif ($plan->price_lifetime !== null && (float) $plan->price_monthly <= 0)
                                ${{ number_format((float) $plan->price_lifetime, 2) }}<span class="text-sm font-normal text-slate-400"> once</span>
                            @else
                                ${{ number_format((float) $plan->price_monthly, 2) }}<span class="text-sm font-normal text-slate-400">/month</span>
                            @endif
                        </p>
                        @if ((float) $plan->price_yearly > 0)
                            <p class="mt-1 text-xs text-slate-400">${{ number_format((float) $plan->price_yearly, 2) }}/year (save 10%)</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}</p>
                        <a href="{{ route('pricing') }}#plan-{{ $plan->slug }}" class="mt-5 rounded-lg border border-slate-700 px-4 py-2 text-center text-sm font-semibold hover:border-sky-500">
                            Choose {{ $plan->name }}
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- FAQ preview --}}
    <section class="mt-16">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold">Common questions</h2>
                <p class="mt-1 text-sm text-slate-400">Short answers about licenses, IP changes and payments.</p>
            </div>
            <a href="{{ route('faq') }}" class="text-sm text-sky-400 hover:underline">Read the full FAQ →</a>
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">How many servers can I use one license on?</h3>
                <p class="mt-2 text-sm text-slate-400">Free covers 1 server IP for your own server. Pro covers 5 server IPs and adds API access and the reseller system.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">I moved to a new server. What do I do?</h3>
                <p class="mt-2 text-sm text-slate-400">Open My License, enter your key and email, then use Change IP to move the license to the new server IP.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Where do I find my license key?</h3>
                <p class="mt-2 text-sm text-slate-400">The key shows on your order page after payment. A free account also keeps all your keys in one dashboard.</p>
            </div>
            <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                <h3 class="font-semibold">Who handles payments and invoices?</h3>
                <p class="mt-2 text-sm text-slate-400">Polar (polar.sh) is the merchant of record. Polar handles the payment and the invoice for each order.</p>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="mt-16 rounded-xl border border-sky-900 bg-sky-950/60 p-8 text-center">
        <h2 class="text-2xl font-bold">Ready to install FreeNetly?</h2>
        <p class="mt-2 text-sm text-slate-300">Install the panel on a fresh Debian or Ubuntu server, then activate your license key.</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('docs.show', 'install') }}" class="rounded-lg bg-sky-500 px-5 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">Install guide</a>
            <a href="{{ route('docs.show', 'activation') }}" class="rounded-lg border border-slate-700 px-5 py-2.5 font-semibold text-slate-200 hover:border-slate-500">Activation guide</a>
            <a href="{{ route('register') }}" class="rounded-lg border border-slate-700 px-5 py-2.5 font-semibold text-slate-200 hover:border-slate-500">Create account</a>
        </div>
    </section>
@endsection
