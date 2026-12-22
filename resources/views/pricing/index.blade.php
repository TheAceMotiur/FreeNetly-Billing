@extends('layouts.app')

@section('title', 'Pricing — FreeNetly Billing')

@section('content')
    <div class="mb-10 text-center">
        <h1 class="text-3xl font-bold sm:text-4xl">FreeNetly Web Control Panel licenses</h1>
        <p class="mt-3 text-slate-400">Pick a plan. Get a license key. Activate it on your server IP.</p>
    </div>

    @if ($plans->isEmpty())
        <p class="text-center text-slate-400">No plans are available right now.</p>
    @else
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($plans as $plan)
                <div id="plan-{{ $plan->slug }}" class="flex flex-col rounded-xl border border-slate-800 bg-slate-900 p-6">
                    <h2 class="text-xl font-semibold">{{ $plan->name }}</h2>
                    <p class="mt-1 min-h-10 text-sm text-slate-400">{{ $plan->description }}</p>

                    <div class="mt-6 space-y-3">
                        @if ((float) $plan->price_monthly > 0)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'monthly']) }}"
                               class="flex items-baseline justify-between rounded-lg border border-slate-700 px-4 py-3 hover:border-sky-500">
                                <span class="text-sm text-slate-300">Monthly</span>
                                <span class="text-lg font-semibold">${{ number_format((float) $plan->price_monthly, 2) }}<span class="text-xs text-slate-400">/mo</span></span>
                            </a>
                        @endif

                        @if ((float) $plan->price_yearly > 0)
                            @php
                                $yearlyDiscount = (float) $plan->price_monthly > 0
                                    ? (int) round((1 - (float) $plan->price_yearly / ((float) $plan->price_monthly * 12)) * 100)
                                    : 0;
                            @endphp
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'yearly']) }}"
                               class="flex items-baseline justify-between rounded-lg border border-slate-700 px-4 py-3 hover:border-sky-500">
                                <span class="text-sm text-slate-300">Yearly @if ($yearlyDiscount > 0)<span class="ml-1 rounded-full bg-emerald-900 px-2 py-0.5 text-xs text-emerald-200">Save {{ $yearlyDiscount }}%</span>@endif</span>
                                <span class="text-lg font-semibold">${{ number_format((float) $plan->price_yearly, 2) }}<span class="text-xs text-slate-400">/yr</span></span>
                            </a>
                        @endif

                        @if ((float) $plan->price_monthly <= 0 && (float) $plan->price_yearly <= 0 && $plan->price_lifetime === null)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'monthly']) }}"
                               class="flex items-baseline justify-between rounded-lg border border-emerald-700 bg-emerald-950 px-4 py-3 hover:border-emerald-400">
                                <span class="text-sm text-emerald-200">Free plan</span>
                                <span class="text-lg font-semibold">$0.00</span>
                            </a>
                        @endif

                        @if ($plan->price_lifetime !== null)
                            <a href="{{ route('checkout.create', ['plan' => $plan->slug, 'cycle' => 'lifetime']) }}"
                               class="flex items-baseline justify-between rounded-lg border border-sky-700 bg-sky-950 px-4 py-3 hover:border-sky-400">
                                <span class="text-sm text-sky-200">Lifetime</span>
                                <span class="text-lg font-semibold">${{ number_format((float) $plan->price_lifetime, 2) }}<span class="text-xs text-slate-400"> once</span></span>
                            </a>
                        @endif
                    </div>

                    <ul class="mt-6 space-y-2 text-sm text-slate-300">
                        <li class="flex gap-2"><span class="text-sky-400">✓</span> Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}</li>
                        @foreach ($plan->features ?? [] as $feature)
                            <li class="flex gap-2"><span class="text-sky-400">✓</span> {{ $feature }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-12 rounded-xl border border-slate-800 bg-slate-900 p-6 text-sm text-slate-400">
        <h2 class="mb-2 text-base font-semibold text-slate-200">How it works</h2>
        <ol class="list-inside list-decimal space-y-1">
            <li>Choose a plan and billing cycle.</li>
            <li>Create an order with your name and email.</li>
            <li>Pay on Polar. Your license key appears on the order page.</li>
            <li>Enter the license key in your FreeNetly Web Control Panel. It activates on your server IP.</li>
            <li>Moved to a new server? <a href="{{ route('licenses.index') }}" class="text-sky-400 hover:underline">Open My License</a> and change the IP yourself.</li>
        </ol>
    </div>
@endsection
