@extends('layouts.app')

@section('title', 'FreeNetly — Web Control Panel for Debian and Ubuntu servers')
@section('description', 'FreeNetly manages Apache websites, MariaDB databases, email, DNS, FTP and backups from one page. Buy a Free or Pro license here.')

@section('content')
    {{-- Hero --}}
    <section class="grid items-center gap-12 py-2 lg:grid-cols-[1.05fr_0.95fr] lg:py-8">
        <div>
            <p class="eyebrow">
                <x-icon name="sparkles" class="h-3.5 w-3.5" />
                License billing for FreeNetly
            </p>
            <h1 class="mt-6 text-4xl font-bold leading-[1.08] tracking-tight text-heading sm:text-5xl lg:text-[3.4rem]">
                A simple web control panel for your
                <span class="bg-gradient-to-r from-[#068fff] via-[#2f9bff] to-[#9b50d7] bg-clip-text text-transparent">Debian and Ubuntu servers.</span>
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-muted">
                FreeNetly manages Apache websites, MariaDB databases, email, DNS, FTP and backups from one page. Buy a license here. Activate it on your server IP. Move to a new server and change the IP yourself.
            </p>
            <div class="mt-9 flex flex-wrap items-center gap-3">
                <a href="{{ route('pricing') }}" class="btn btn-primary btn-lg">
                    <x-icon name="credit-card" class="h-5 w-5" /> Buy a license
                </a>
                <a href="{{ route('docs.index') }}" class="btn btn-secondary btn-lg">
                    <x-icon name="book-open" class="h-5 w-5" /> Read the docs
                </a>
                <a href="{{ route('licenses.index') }}" class="inline-flex items-center gap-1.5 px-3 py-3 font-medium text-body transition hover:text-heading">
                    I have a key <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted">
                <li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="h-4 w-4 text-success" /> Free plan for your own server</li>
                <li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="h-4 w-4 text-success" /> Pro plan with API and resellers</li>
                <li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="h-4 w-4 text-success" /> Change server IP yourself</li>
            </ul>
            <p class="mt-6 text-sm text-faint">
                Already a customer? <a href="{{ route('login') }}" class="link">Log in</a> to open your dashboard.
            </p>
        </div>

        <div class="relative">
            <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-gradient-to-br from-accent-bg/20 via-[#9b50d7]/10 to-transparent blur-2xl"></div>
            <div class="card overflow-hidden p-0">
                <div class="flex items-center gap-2 border-b border-line bg-surface-deep/70 px-4 py-3 text-xs text-muted">
                    <span class="h-2.5 w-2.5 rounded-full bg-danger"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-warning"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-success"></span>
                    <span class="ml-2 inline-flex items-center gap-1.5 font-mono">
                        <x-icon name="server-stack" class="h-4 w-4 text-accent" /> Activate license on your server
                    </span>
                </div>
                <pre class="overflow-x-auto px-4 py-4 text-xs leading-relaxed text-body"><code>POST {{ url('/api/v1/licenses/activate') }}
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
                <div class="grid grid-cols-3 divide-x divide-line border-t border-line bg-surface-deep/60 text-xs">
                    <div class="flex flex-col items-center gap-1 px-3 py-3 text-muted">
                        <x-icon name="shield-check" class="h-4 w-4 text-success" />
                        <span>Verified license</span>
                    </div>
                    <div class="flex flex-col items-center gap-1 px-3 py-3 text-muted">
                        <x-icon name="globe" class="h-4 w-4 text-accent" />
                        <span>IP locked</span>
                    </div>
                    <div class="flex flex-col items-center gap-1 px-3 py-3 text-muted">
                        <x-icon name="bolt" class="h-4 w-4 text-warning" />
                        <span>Instant activation</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Quick facts --}}
    <section class="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="server-stack" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">Free</p>
                <p class="mt-1 text-sm text-muted">One server IP for your own server.</p>
            </div>
        </div>
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="bolt" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">$20/month</p>
                <p class="mt-1 text-sm text-muted">Pro adds API access and reseller tools.</p>
            </div>
        </div>
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="receipt-percent" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">Save 10%</p>
                <p class="mt-1 text-sm text-muted">Pay yearly for Pro at $216.</p>
            </div>
        </div>
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="shield-check" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">Polar payments</p>
                <p class="mt-1 text-sm text-muted">Secure checkout, invoices and receipts.</p>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="mt-20">
        <div class="max-w-2xl">
            <p class="eyebrow"><x-icon name="sparkles" class="h-3.5 w-3.5" /> Features</p>
            <h2 class="section-title mt-4">What you get</h2>
            <p class="mt-2 text-muted">Everything you need to run and license your panel, in one place.</p>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="globe" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">IP-based licenses</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Each license locks to your server IP. One plan can cover several servers.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="arrows-right-left" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Change IP from the website</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Moved to a new server? Open My License and change the IP yourself. No support ticket needed.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="squares" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Your own account dashboard</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Create a free account to see all your licenses and orders in one place.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="credit-card" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Pay with Polar</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Checkout, invoices and payments run through Polar (polar.sh). Pay monthly, or pay yearly and save 10%.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="key" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">License key in seconds</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">After payment, Polar confirms the order and your key shows on the order page right away.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="users" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Pro: API access and reseller system</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Free is for your own server. Pro adds the panel API and the reseller system, so you can sell hosting.</p>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="mt-20">
        <div class="max-w-2xl">
            <p class="eyebrow"><x-icon name="arrow-path" class="h-3.5 w-3.5" /> How it works</p>
            <h2 class="section-title mt-4">How it works</h2>
            <p class="mt-2 text-muted">From plan to activation in four short steps.</p>
        </div>
        <ol class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#068fff] to-[#9b50d7] text-sm font-bold text-on-accent">1</span>
                <p class="mt-4 font-semibold text-heading">Pick a plan</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Choose Free for your own server, or Pro to sell hosting with API access and resellers.</p>
            </li>
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#068fff] to-[#9b50d7] text-sm font-bold text-on-accent">2</span>
                <p class="mt-4 font-semibold text-heading">Pay on Polar</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Enter your name and email, then finish the payment on Polar checkout.</p>
            </li>
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#068fff] to-[#9b50d7] text-sm font-bold text-on-accent">3</span>
                <p class="mt-4 font-semibold text-heading">Get your key</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Your license key appears on the order page. Keep the key and your email safe.</p>
            </li>
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#068fff] to-[#9b50d7] text-sm font-bold text-on-accent">4</span>
                <p class="mt-4 font-semibold text-heading">Activate on your server</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Enter the key in the FreeNetly panel. It binds to your server IP and is ready to use.</p>
            </li>
        </ol>
    </section>

    {{-- Pricing preview --}}
    <section class="mt-20">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow"><x-icon name="tag" class="h-3.5 w-3.5" /> Plans</p>
                <h2 class="section-title mt-4">Plans</h2>
                <p class="mt-2 text-muted">Simple prices. Pick the number of server IPs you need.</p>
            </div>
            <a href="{{ route('pricing') }}" class="link inline-flex items-center gap-1.5 text-sm">See all plans <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>

        @if ($plans->isEmpty())
            <p class="mt-6 text-sm text-muted">No plans are available right now.</p>
        @else
            <div class="mt-8 grid gap-5 md:grid-cols-2">
                @foreach ($plans as $plan)
                    <div class="card card-hover relative flex flex-col overflow-hidden p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-semibold text-heading">{{ $plan->name }}</h3>
                                <p class="mt-1 text-sm text-muted">{{ $plan->description }}</p>
                            </div>
                            <span class="icon-tile"><x-icon :name="(float) $plan->price_monthly > 0 ? 'bolt' : 'server-stack'" class="h-5 w-5" /></span>
                        </div>
                        <p class="mt-5 text-3xl font-bold text-heading">
                            @if ((float) $plan->price_monthly <= 0 && (float) $plan->price_yearly <= 0 && $plan->price_lifetime === null)
                                Free
                            @elseif ($plan->price_lifetime !== null && (float) $plan->price_monthly <= 0)
                                ${{ number_format((float) $plan->price_lifetime, 2) }}<span class="text-sm font-normal text-muted"> once</span>
                            @else
                                ${{ number_format((float) $plan->price_monthly, 2) }}<span class="text-sm font-normal text-muted">/month</span>
                            @endif
                        </p>
                        @if ((float) $plan->price_yearly > 0)
                            <p class="mt-1.5 text-xs text-muted">${{ number_format((float) $plan->price_yearly, 2) }}/year (save 10%)</p>
                        @endif
                        <p class="mt-4 flex items-center gap-2 text-sm text-body">
                            <x-icon name="check-circle" class="h-4 w-4 text-accent" />
                            Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}
                        </p>
                        @foreach ($plan->features ?? [] as $feature)
                            <p class="mt-2 flex items-center gap-2 text-sm text-body">
                                <x-icon name="check" class="h-4 w-4 text-accent" /> {{ $feature }}
                            </p>
                        @endforeach
                        <a href="{{ route('pricing') }}#plan-{{ $plan->slug }}" class="btn btn-secondary mt-6 w-full">
                            Choose {{ $plan->name }} <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- FAQ preview --}}
    <section class="mt-20">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow"><x-icon name="question-mark-circle" class="h-3.5 w-3.5" /> FAQ</p>
                <h2 class="section-title mt-4">Common questions</h2>
                <p class="mt-2 text-muted">Short answers about licenses, IP changes and payments.</p>
            </div>
            <a href="{{ route('faq') }}" class="link inline-flex items-center gap-1.5 text-sm">Read the full FAQ <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    How many servers can I use one license on?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">Free covers 1 server IP for your own server. Pro covers 5 server IPs and adds API access and the reseller system.</p>
            </div>
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    I moved to a new server. What do I do?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">Open My License, enter your key and email, then use Change IP to move the license to the new server IP.</p>
            </div>
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    Where do I find my license key?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">The key shows on your order page after payment. A free account also keeps all your keys in one dashboard.</p>
            </div>
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    Who handles payments and invoices?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">Polar (polar.sh) is the merchant of record. Polar handles the payment and the invoice for each order.</p>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="relative mt-20 overflow-hidden rounded-3xl border border-accent/20 bg-gradient-to-br from-accent-bg/15 via-[#9b50d7]/10 to-transparent p-8 text-center sm:p-12">
        <div class="pointer-events-none absolute inset-x-0 -top-24 mx-auto h-48 w-2/3 rounded-full bg-accent-bg/20 blur-3xl"></div>
        <div class="relative">
            <span class="icon-tile mx-auto"><x-icon name="sparkles" class="h-5 w-5" /></span>
            <h2 class="mt-5 text-2xl font-bold tracking-tight text-heading sm:text-3xl">Ready to install FreeNetly?</h2>
            <p class="mx-auto mt-3 max-w-xl text-body">Install the panel on a fresh Debian or Ubuntu server, then activate your license key.</p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                <a href="{{ route('docs.show', 'install') }}" class="btn btn-primary btn-lg"><x-icon name="book-open" class="h-5 w-5" /> Install guide</a>
                <a href="{{ route('docs.show', 'activation') }}" class="btn btn-secondary btn-lg"><x-icon name="key" class="h-5 w-5" /> Activation guide</a>
                <a href="{{ route('register') }}" class="btn btn-secondary btn-lg"><x-icon name="user-plus" class="h-5 w-5" /> Create account</a>
            </div>
        </div>
    </section>
@endsection
