@extends('layouts.app')

@section('title', 'Licenses and Pricing — FreeNetly Web Control Panel')
@section('description', 'Compare FreeNetly license plans. The Free plan covers one server IP for personal use. Pro adds five server IPs and API access for $20 per month or $216 per year.')
@section('schema')
@php
    $offers = [];
    foreach ($plans as $plan) {
        $base = route('pricing').'#plan-'.$plan->slug;
        if ((float) $plan->price_monthly > 0) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => $plan->name.' Monthly',
                'price' => number_format((float) $plan->price_monthly, 2, '.', ''),
                'priceCurrency' => 'USD',
                'description' => 'Up to '.$plan->max_ips.' server IPs. Billed monthly.',
                'url' => $base,
            ];
        }
        if ((float) $plan->price_yearly > 0) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => $plan->name.' Yearly',
                'price' => number_format((float) $plan->price_yearly, 2, '.', ''),
                'priceCurrency' => 'USD',
                'description' => 'Up to '.$plan->max_ips.' server IPs. Billed yearly.',
                'url' => $base,
            ];
        }
        if ((float) $plan->price_monthly <= 0 && (float) $plan->price_yearly <= 0 && $plan->price_lifetime === null) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => $plan->name,
                'price' => '0.00',
                'priceCurrency' => 'USD',
                'description' => 'Up to '.$plan->max_ips.' server IPs. Free plan.',
                'url' => $base,
            ];
        }
        if ($plan->price_lifetime !== null) {
            $offers[] = [
                '@type' => 'Offer',
                'name' => $plan->name.' Lifetime',
                'price' => number_format((float) $plan->price_lifetime, 2, '.', ''),
                'priceCurrency' => 'USD',
                'description' => 'One-time payment.',
                'url' => $base,
            ];
        }
    }
@endphp
{!! json_encode([
    '@'.'context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => 'FreeNetly Web Control Panel License',
    'description' => 'License for the FreeNetly web control panel for Debian and Ubuntu servers.',
    'brand' => ['@type' => 'Brand', 'name' => 'FreeNetly'],
    'url' => route('pricing'),
    'offers' => $offers,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
@endsection

@section('content')
    <div class="mx-auto mb-12 max-w-2xl text-center">
        <p class="eyebrow"><x-icon name="tag" class="h-3.5 w-3.5" /> Pricing</p>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-heading sm:text-4xl">FreeNetly licenses and pricing</h1>
        <p class="mt-3 text-muted">Choose the plan that fits your servers. Your license key activates on your server IP as soon as checkout completes.</p>
    </div>

    @if ($plans->isEmpty())
        <p class="text-center text-muted">No plans are available right now.</p>
    @else
        <div class="mx-auto grid max-w-4xl gap-6 md:grid-cols-2">
            @foreach ($plans as $plan)
                @php $isPaid = (float) $plan->price_monthly > 0 || (float) $plan->price_yearly > 0 || $plan->price_lifetime !== null; @endphp
                <div id="plan-{{ $plan->slug }}" class="card card-hover relative flex scroll-mt-24 flex-col overflow-hidden p-6 {{ $isPaid ? 'border-line-strong' : '' }}">
                    @if ($isPaid)
                        <span class="absolute right-5 top-5 rounded-full border border-accent/25 bg-accent/10 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-accent">Pro plan</span>
                    @endif
                    <span class="icon-tile"><x-icon :name="$isPaid ? 'bolt' : 'server-stack'" class="h-5 w-5" /></span>
                    <h2 class="mt-4 text-xl font-semibold text-heading">{{ $plan->name }}</h2>
                    <p class="mt-1 min-h-10 text-sm text-muted">{{ $plan->displayDescription() }}</p>

                    <div class="mt-6 space-y-3">
                        @if ((float) $plan->price_monthly > 0)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'monthly']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-line bg-surface-deep/60 px-4 py-3 transition hover:border-accent hover:bg-surface-deep">
                                <span class="text-sm text-body">Monthly</span>
                                <span class="text-lg font-semibold text-heading">${{ number_format((float) $plan->price_monthly, 2) }}<span class="text-xs font-normal text-muted">/mo</span></span>
                            </a>
                        @endif

                        @if ((float) $plan->price_yearly > 0)
                            @php
                                $yearlyDiscount = (float) $plan->price_monthly > 0
                                    ? (int) round((1 - (float) $plan->price_yearly / ((float) $plan->price_monthly * 12)) * 100)
                                    : 0;
                            @endphp
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'yearly']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-accent/30 bg-accent/5 px-4 py-3 transition hover:border-accent hover:bg-accent/10">
                                <span class="inline-flex items-center gap-2 text-sm text-body-strong">Yearly @if ($yearlyDiscount > 0)<span class="rounded-full bg-success/15 px-1.5 py-0.5 text-xs font-semibold text-success">Save {{ $yearlyDiscount }}%</span>@endif</span>
                                <span class="text-lg font-semibold text-heading">${{ number_format((float) $plan->price_yearly, 2) }}<span class="text-xs font-normal text-muted">/yr</span></span>
                            </a>
                        @endif

                        @if ((float) $plan->price_monthly <= 0 && (float) $plan->price_yearly <= 0 && $plan->price_lifetime === null)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'monthly']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-success/40 bg-success/10 px-4 py-3 transition hover:border-success">
                                <span class="inline-flex items-center gap-1.5 text-sm text-success"><x-icon name="check-circle" class="h-4 w-4" /> Free plan</span>
                                <span class="text-lg font-semibold text-heading">$0.00</span>
                            </a>
                        @endif

                        @if ($plan->price_lifetime !== null)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'lifetime']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-accent/30 bg-accent/5 px-4 py-3 transition hover:border-accent hover:bg-accent/10">
                                <span class="text-sm text-accent">Lifetime</span>
                                <span class="text-lg font-semibold text-heading">${{ number_format((float) $plan->price_lifetime, 2) }}<span class="text-xs font-normal text-muted"> once</span></span>
                            </a>
                        @endif
                    </div>

                    <ul class="mt-6 space-y-2.5 border-t border-line pt-5 text-sm text-body">
                        <li class="flex items-center gap-2.5"><x-icon name="check-circle" class="h-4 w-4 shrink-0 text-accent" /> Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}</li>
                        @foreach ($plan->displayFeatures() as $feature)
                            <li class="flex items-center gap-2.5"><x-icon name="check" class="h-4 w-4 shrink-0 text-accent" /> {{ $feature }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card mx-auto mt-12 max-w-4xl p-6 text-sm text-muted">
        <h2 class="flex items-center gap-2 text-base font-semibold text-heading"><x-icon name="arrow-path" class="h-5 w-5 text-accent" /> How it works</h2>
        <ol class="mt-4 space-y-2">
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-chip text-[11px] font-bold text-accent">1</span> Choose a plan and a billing cycle.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-chip text-[11px] font-bold text-accent">2</span> Enter your name and email to create your order.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-chip text-[11px] font-bold text-accent">3</span> Complete payment on Polar. Your license key appears on the order page.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-chip text-[11px] font-bold text-accent">4</span> Enter the license key in your FreeNetly panel. It activates on your server IP.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-chip text-[11px] font-bold text-accent">5</span> Moved to a new server? <a href="{{ route('licenses.index') }}" class="link">Open My License</a> and change the IP yourself.</li>
        </ol>
    </div>
@endsection
