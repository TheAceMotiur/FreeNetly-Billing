@extends('layouts.app')

@section('title', 'FreeNetly — Web Control Panel for Debian and Ubuntu Servers')
@section('description', 'FreeNetly is a web control panel for Debian and Ubuntu servers. Manage Apache websites, MariaDB databases, email, DNS, FTP and backups from one dashboard. Free and Pro licenses available.')
@section('schema')
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            'name' => 'FreeNetly',
            'url' => route('home'),
            'logo' => asset('brand/icon-512.png'),
            'description' => 'FreeNetly builds a web control panel for Debian and Ubuntu servers.',
        ],
        [
            '@type' => 'WebSite',
            'name' => 'FreeNetly',
            'url' => route('home'),
            'description' => 'Official website for the FreeNetly web control panel, licenses and documentation.',
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'FreeNetly',
            'applicationCategory' => 'WebApplication',
            'operatingSystem' => 'Debian, Ubuntu, Linux Mint, Pop!_OS',
            'description' => 'Web control panel for Debian and Ubuntu servers. Manage websites, databases, email, DNS, FTP and backups from one dashboard.',
            'offers' => [
                [
                    '@type' => 'Offer',
                    'name' => 'Free',
                    'price' => '0.00',
                    'priceCurrency' => 'USD',
                    'description' => 'For personal servers. One server IP, core panel features.',
                    'url' => route('pricing').'#plan-free',
                ],
                [
                    '@type' => 'Offer',
                    'name' => 'Pro',
                    'price' => '20.00',
                    'priceCurrency' => 'USD',
                    'description' => 'For larger server setups. Five server IPs, API access and priority support.',
                    'url' => route('pricing').'#plan-pro',
                ],
            ],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
@endsection

@section('content')
    {{-- Hero --}}
    <section class="grid items-center gap-12 py-2 lg:grid-cols-[1.05fr_0.95fr] lg:py-8">
        <div>
            <p class="eyebrow">
                <x-icon name="sparkles" class="h-3.5 w-3.5" />
                Web control panel for Linux servers
            </p>
            <h1 class="mt-6 text-4xl font-bold leading-[1.08] tracking-tight text-heading sm:text-5xl lg:text-[3.4rem]">
                A modern web control panel for your
                <span class="text-heading">Debian and Ubuntu servers.</span>
            </h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-muted">
                FreeNetly brings Apache websites, MariaDB databases, email, DNS, FTP and backups into one clean dashboard. Choose a plan, activate your license on your server IP, and change the IP yourself whenever you move servers.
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
                <li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="h-4 w-4 text-success" /> Free plan for personal servers</li>
                <li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="h-4 w-4 text-success" /> Pro plan with API access and five server IPs</li>
                <li class="inline-flex items-center gap-2"><x-icon name="check-circle" class="h-4 w-4 text-success" /> Change your server IP at any time</li>
            </ul>
            <p class="mt-6 text-sm text-faint">
                Already a customer? <a href="{{ route('login') }}" class="link">Log in</a> to open your dashboard.
            </p>
        </div>

        <div class="relative min-w-0">
            <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-gradient-to-br from-accent/10 via-transparent to-transparent blur-2xl"></div>
            <div class="card overflow-hidden p-0">
                <div class="flex items-center gap-2 border-b border-line bg-surface-deep/70 px-4 py-3 text-xs text-muted">
                    <span class="h-2.5 w-2.5 rounded-full bg-danger"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-warning"></span>
                    <span class="h-2.5 w-2.5 rounded-full bg-success"></span>
                    <span class="ml-2 inline-flex items-center gap-1.5 font-mono">
                        <x-icon name="server-stack" class="h-4 w-4 text-accent" /> Activate a license on your server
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
                <p class="text-lg font-bold text-heading">Free plan</p>
                <p class="mt-1 text-sm text-muted">One server IP for personal projects and single-server setups.</p>
            </div>
        </div>
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="bolt" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">$20/month</p>
                <p class="mt-1 text-sm text-muted">Pro adds five server IPs, API access and priority support.</p>
            </div>
        </div>
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="receipt-percent" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">Save 10%</p>
                <p class="mt-1 text-sm text-muted">Choose yearly billing for Pro at $216 per year.</p>
            </div>
        </div>
        <div class="card card-hover flex items-start gap-4 p-5">
            <span class="icon-tile"><x-icon name="shield-check" class="h-5 w-5" /></span>
            <div>
                <p class="text-lg font-bold text-heading">Polar payments</p>
                <p class="mt-1 text-sm text-muted">Secure checkout with invoices and receipts for every order.</p>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="mt-20">
        <div class="max-w-2xl">
            <p class="eyebrow"><x-icon name="sparkles" class="h-3.5 w-3.5" /> Features</p>
            <h2 class="section-title mt-4">Everything you need to run FreeNetly</h2>
            <p class="mt-2 text-muted">Licensing, activation and account tools for your own Debian and Ubuntu servers.</p>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="globe" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">IP-based license activation</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Each license binds to the public IP of your server. One license can cover several servers, depending on your plan.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="arrows-right-left" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Self-service IP changes</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Moved to a new server? Open My License and update the IP yourself. Changes apply at once, with no support ticket needed.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="squares" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">One account for everything</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Create a free account to review all your licenses, activations and orders in one place.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="credit-card" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Secure checkout with Polar</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Payments, invoices and receipts are handled by Polar (polar.sh). Pay monthly, or choose yearly billing and save 10%.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="key" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Instant license delivery</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">As soon as Polar confirms your payment, your license key appears on the order page.</p>
            </div>
            <div class="card card-hover p-6">
                <span class="icon-tile"><x-icon name="users" class="h-5 w-5" /></span>
                <h3 class="mt-4 font-semibold text-heading">Built for larger server setups</h3>
                <p class="mt-2 text-sm leading-relaxed text-muted">Pro includes the panel API and covers five server IPs, so you can manage more servers with one license.</p>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="mt-20">
        <div class="max-w-2xl">
            <p class="eyebrow"><x-icon name="arrow-path" class="h-3.5 w-3.5" /> How it works</p>
            <h2 class="section-title mt-4">Get started in four simple steps</h2>
            <p class="mt-2 text-muted">From choosing a plan to activating your license in a few minutes.</p>
        </div>
        <ol class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-accent-bg text-sm font-bold text-on-accent">1</span>
                <p class="mt-4 font-semibold text-heading">Choose a plan</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Start with Free for one server, or pick Pro for five server IPs and API access.</p>
            </li>
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-accent-bg text-sm font-bold text-on-accent">2</span>
                <p class="mt-4 font-semibold text-heading">Complete checkout</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Enter your name and email, then finish payment on the secure Polar checkout page.</p>
            </li>
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-accent-bg text-sm font-bold text-on-accent">3</span>
                <p class="mt-4 font-semibold text-heading">Receive your key</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Your license key is shown on the order page. Keep the key and your email in a safe place.</p>
            </li>
            <li class="card card-hover relative p-6">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-accent-bg text-sm font-bold text-on-accent">4</span>
                <p class="mt-4 font-semibold text-heading">Activate and go live</p>
                <p class="mt-1.5 text-sm leading-relaxed text-muted">Enter the key in your FreeNetly panel. It binds to your server IP and is ready to use.</p>
            </li>
        </ol>
    </section>

    {{-- Pricing preview --}}
    <section class="mt-20">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow"><x-icon name="tag" class="h-3.5 w-3.5" /> Plans</p>
                <h2 class="section-title mt-4">Plans</h2>
                <p class="mt-2 text-muted">Straightforward pricing. Pick the number of server IPs you need.</p>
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
                                <p class="mt-1 text-sm text-muted">{{ $plan->displayDescription() }}</p>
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
                        @foreach ($plan->displayFeatures() as $feature)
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
                <p class="mt-2 text-muted">Clear answers about licenses, server IP changes and payments.</p>
            </div>
            <a href="{{ route('faq') }}" class="link inline-flex items-center gap-1.5 text-sm">Read the full FAQ <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        <div class="mt-8 grid gap-4 md:grid-cols-2">
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    How many servers can I use one license on?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">The Free plan covers one server IP for personal use. Pro covers five server IPs and adds API access and priority support.</p>
            </div>
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    I moved to a new server. What should I do?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">Open My License, enter your license key and email, then select Change IP to move the license to your new server IP.</p>
            </div>
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    Where do I find my license key?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">Your key appears on the order page after payment. A free account also keeps all your keys in one dashboard.</p>
            </div>
            <div class="card card-hover p-5">
                <h3 class="flex items-start gap-3 font-semibold text-heading">
                    <x-icon name="question-mark-circle" class="mt-0.5 h-5 w-5 shrink-0 text-accent" />
                    Who handles payments and invoices?
                </h3>
                <p class="mt-2 pl-8 text-sm leading-relaxed text-muted">Polar (polar.sh) is the merchant of record. Polar processes each payment and issues the matching invoice.</p>
            </div>
        </div>
    </section>

    {{-- Community and reviews --}}
    <section class="mt-20">
        <div class="max-w-2xl">
            <p class="eyebrow"><x-icon name="chat" class="h-3.5 w-3.5" /> Community</p>
            <h2 class="section-title mt-4">Find FreeNetly on Product Hunt and Trustpilot</h2>
            <p class="mt-2 text-muted">Follow the launch, leave feedback and share your experience with other server admins.</p>
        </div>
        <div class="mt-8 grid gap-5 md:grid-cols-2">
            <div class="card card-hover flex flex-col p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#DA552F] text-base font-bold text-white" aria-hidden="true">P</span>
                    <div>
                        <p class="font-semibold text-heading">Product Hunt</p>
                        <p class="text-xs text-muted">Launch and upvotes</p>
                    </div>
                </div>
                <p class="mt-4 flex-1 text-sm leading-relaxed text-muted">Follow the FreeNetly launch on Product Hunt. Leave a comment, ask a question, and upvote if FreeNetly helps you.</p>
                <a href="{{ config('billing.producthunt_url') }}" target="_blank" rel="noopener" class="btn btn-secondary mt-5 self-start">
                    View on Product Hunt <x-icon name="arrow-top-right" class="h-4 w-4" />
                </a>
            </div>
            <div class="card card-hover flex flex-col p-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[#00B67A] text-white" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.25l2.95 6.36 6.8.62-5.1 4.46 1.5 6.68L12 16.94l-6.15 3.43 1.5-6.68-5.1-4.46 6.8-.62L12 2.25z" /></svg>
                    </span>
                    <div>
                        <p class="font-semibold text-heading">Trustpilot</p>
                        <p class="text-xs text-muted">Customer reviews</p>
                    </div>
                </div>
                <p class="mt-4 flex-1 text-sm leading-relaxed text-muted">Read what customers say about FreeNetly, or write your own review. Your feedback helps other admins choose the right panel.</p>
                <a href="{{ config('billing.trustpilot_url') }}" target="_blank" rel="noopener" class="btn btn-secondary mt-5 self-start">
                    Review us on Trustpilot <x-icon name="arrow-top-right" class="h-4 w-4" />
                </a>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="relative mt-20 overflow-hidden rounded-[24px] border border-line bg-surface p-8 text-center sm:p-12">
        <div class="pointer-events-none absolute inset-x-0 -top-24 mx-auto h-48 w-2/3 rounded-full bg-accent/10 blur-3xl"></div>
        <div class="relative">
            <span class="icon-tile mx-auto"><x-icon name="sparkles" class="h-5 w-5" /></span>
            <h2 class="mt-5 text-2xl font-bold tracking-tight text-heading sm:text-3xl">Ready to launch FreeNetly?</h2>
            <p class="mx-auto mt-3 max-w-xl text-body">Install the panel on a fresh Debian or Ubuntu server, then activate your license key. It takes only a few minutes.</p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                <a href="{{ route('docs.show', 'install') }}" class="btn btn-primary btn-lg"><x-icon name="book-open" class="h-5 w-5" /> Install guide</a>
                <a href="{{ route('docs.show', 'activation') }}" class="btn btn-secondary btn-lg"><x-icon name="key" class="h-5 w-5" /> Activation guide</a>
                <a href="{{ route('register') }}" class="btn btn-secondary btn-lg"><x-icon name="user-plus" class="h-5 w-5" /> Create account</a>
            </div>
        </div>
    </section>
@endsection
