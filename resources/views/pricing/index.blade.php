@extends('layouts.app')

@section('title', 'Pricing — FreeNetly Billing')
@section('description', 'Pick a FreeNetly license plan. Free for your own server, Pro for API access and reseller tools.')

@section('content')
    <div class="mx-auto mb-12 max-w-2xl text-center">
        <p class="eyebrow"><x-icon name="tag" class="h-3.5 w-3.5" /> Pricing</p>
        <h1 class="mt-4 text-3xl font-bold tracking-tight text-white sm:text-4xl">FreeNetly Web Control Panel licenses</h1>
        <p class="mt-3 text-slate-400">Pick a plan. Get a license key. Activate it on your server IP.</p>
    </div>

    @if ($plans->isEmpty())
        <p class="text-center text-slate-400">No plans are available right now.</p>
    @else
        <div class="mx-auto grid max-w-4xl gap-6 md:grid-cols-2">
            @foreach ($plans as $plan)
                @php $isPaid = (float) $plan->price_monthly > 0 || (float) $plan->price_yearly > 0 || $plan->price_lifetime !== null; @endphp
                <div id="plan-{{ $plan->slug }}" class="card card-hover relative flex scroll-mt-24 flex-col overflow-hidden p-6 {{ $isPaid ? 'border-sky-400/30' : '' }}">
                    @if ($isPaid)
                        <span class="absolute right-5 top-5 rounded-full bg-sky-400/15 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-sky-300">API + Resellers</span>
                    @endif
                    <span class="icon-tile"><x-icon :name="$isPaid ? 'bolt' : 'server-stack'" class="h-5 w-5" /></span>
                    <h2 class="mt-4 text-xl font-semibold text-white">{{ $plan->name }}</h2>
                    <p class="mt-1 min-h-10 text-sm text-slate-400">{{ $plan->description }}</p>

                    <div class="mt-6 space-y-3">
                        @if ((float) $plan->price_monthly > 0)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'monthly']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-slate-700/80 bg-slate-950/50 px-4 py-3 transition hover:border-sky-400 hover:bg-slate-950">
                                <span class="text-sm text-slate-300">Monthly</span>
                                <span class="text-lg font-semibold text-white">${{ number_format((float) $plan->price_monthly, 2) }}<span class="text-xs font-normal text-slate-400">/mo</span></span>
                            </a>
                        @endif

                        @if ((float) $plan->price_yearly > 0)
                            @php
                                $yearlyDiscount = (float) $plan->price_monthly > 0
                                    ? (int) round((1 - (float) $plan->price_yearly / ((float) $plan->price_monthly * 12)) * 100)
                                    : 0;
                            @endphp
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'yearly']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-sky-400/40 bg-sky-400/5 px-4 py-3 transition hover:border-sky-400 hover:bg-sky-400/10">
                                <span class="inline-flex items-center gap-2 text-sm text-slate-200">Yearly @if ($yearlyDiscount > 0)<span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-300">Save {{ $yearlyDiscount }}%</span>@endif</span>
                                <span class="text-lg font-semibold text-white">${{ number_format((float) $plan->price_yearly, 2) }}<span class="text-xs font-normal text-slate-400">/yr</span></span>
                            </a>
                        @endif

                        @if ((float) $plan->price_monthly <= 0 && (float) $plan->price_yearly <= 0 && $plan->price_lifetime === null)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'monthly']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-emerald-400/40 bg-emerald-500/10 px-4 py-3 transition hover:border-emerald-400">
                                <span class="inline-flex items-center gap-1.5 text-sm text-emerald-200"><x-icon name="check-circle" class="h-4 w-4" /> Free plan</span>
                                <span class="text-lg font-semibold text-white">$0.00</span>
                            </a>
                        @endif

                        @if ($plan->price_lifetime !== null)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'lifetime']) }}"
                               class="flex items-baseline justify-between rounded-xl border border-sky-400/40 bg-sky-400/10 px-4 py-3 transition hover:border-sky-400">
                                <span class="text-sm text-sky-200">Lifetime</span>
                                <span class="text-lg font-semibold text-white">${{ number_format((float) $plan->price_lifetime, 2) }}<span class="text-xs font-normal text-slate-400"> once</span></span>
                            </a>
                        @endif
                    </div>

                    <ul class="mt-6 space-y-2.5 border-t border-white/[0.06] pt-5 text-sm text-slate-300">
                        <li class="flex items-center gap-2.5"><x-icon name="check-circle" class="h-4 w-4 shrink-0 text-sky-400" /> Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}</li>
                        @foreach ($plan->features ?? [] as $feature)
                            <li class="flex items-center gap-2.5"><x-icon name="check" class="h-4 w-4 shrink-0 text-sky-400" /> {{ $feature }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card mx-auto mt-12 max-w-4xl p-6 text-sm text-slate-400">
        <h2 class="flex items-center gap-2 text-base font-semibold text-white"><x-icon name="arrow-path" class="h-5 w-5 text-sky-400" /> How it works</h2>
        <ol class="mt-4 space-y-2">
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-800 text-[11px] font-bold text-sky-300">1</span> Choose a plan and billing cycle.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-800 text-[11px] font-bold text-sky-300">2</span> Create an order with your name and email.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-800 text-[11px] font-bold text-sky-300">3</span> Pay on Polar. Your license key appears on the order page.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-800 text-[11px] font-bold text-sky-300">4</span> Enter the license key in your FreeNetly Web Control Panel. It activates on your server IP.</li>
            <li class="flex gap-3"><span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-800 text-[11px] font-bold text-sky-300">5</span> Moved to a new server? <a href="{{ route('licenses.index') }}" class="link">Open My License</a> and change the IP yourself.</li>
        </ol>
    </div>
@endsection
