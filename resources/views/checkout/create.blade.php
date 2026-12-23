@extends('layouts.app')

@section('title', 'Checkout — FreeNetly Billing')

@section('content')
    <div class="mx-auto max-w-xl">
        <a href="{{ route('pricing') }}" class="text-sm text-slate-400 hover:text-white">← Back to pricing</a>

        <div class="mt-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
            <h1 class="text-2xl font-bold">Checkout</h1>

            <div class="mt-4 flex items-center justify-between rounded-lg bg-slate-950 px-4 py-3">
                <div>
                    <p class="font-semibold">{{ $plan->name }} <span class="text-slate-400">— {{ \App\Models\Plan::cycleLabel($cycle) }}</span></p>
                    <p class="text-xs text-slate-400">Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}</p>
                </div>
                <p class="text-xl font-bold">${{ number_format((float) $amount, 2) }}</p>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('checkout.store', $plan->slug) }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="billing_cycle" value="{{ $cycle }}">

                <div>
                    <label for="customer_name" class="mb-1 block text-sm text-slate-300">Your name</label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', auth()->user()?->name) }}" required
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
                </div>

                <div>
                    <label for="customer_email" class="mb-1 block text-sm text-slate-300">Email</label>
                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', auth()->user()?->email) }}" required
                           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-slate-100 focus:border-sky-500 focus:outline-none">
                    <p class="mt-1 text-xs text-slate-500">Use this email to look up your license and change your server IP later.</p>
                </div>

                <div class="rounded-lg border border-slate-800 bg-slate-950 px-4 py-3 text-sm text-slate-400">
                    @if ((float) $amount <= 0)
                        This plan is free. No payment is needed. Your license key appears on the next page.
                    @elseif ($gateway === 'polar')
                        Payment: you will finish the payment on <span class="text-sky-300">Polar checkout</span>, then return to your order page.
                    @elseif ($gateway === 'demo')
                        Payment mode: <span class="text-sky-300">demo (instant test payment)</span>
                    @else
                        Payment method: <span class="text-sky-300">bank transfer</span>. You will get payment details on the next page.
                    @endif
                </div>

                <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
                    @if ((float) $amount <= 0)
                        Get free license
                    @else
                        {{ $gateway === 'polar' ? 'Continue to Polar checkout' : 'Place order' }} — ${{ number_format((float) $amount, 2) }}
                    @endif
                </button>
            </form>
        </div>
    </div>
@endsection
