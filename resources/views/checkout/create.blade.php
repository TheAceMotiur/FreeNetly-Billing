@extends('layouts.app')

@section('title', 'Checkout — FreeNetly')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="mx-auto max-w-xl">
        <a href="{{ route('pricing') }}" class="text-sm text-muted hover:text-heading">← Back to pricing</a>

        <div class="mt-4 rounded-xl border border-line bg-surface p-6">
            <h1 class="text-2xl font-bold">Checkout</h1>

            <div class="mt-4 flex items-center justify-between rounded-lg bg-surface-deep px-4 py-3">
                <div>
                    <p class="font-semibold">{{ $plan->name }} <span class="text-muted">— {{ \App\Models\Plan::cycleLabel($cycle) }}</span></p>
                    <p class="text-xs text-muted">Up to {{ $plan->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $plan->max_ips) }}</p>
                </div>
                <p class="text-xl font-bold">${{ number_format((float) $amount, 2) }}</p>
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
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
                    <label for="customer_name" class="mb-1 block text-sm text-body">Your name</label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', auth()->user()?->name) }}" required
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-heading focus:border-accent focus:outline-none">
                </div>

                <div>
                    <label for="customer_email" class="mb-1 block text-sm text-body">Email</label>
                    <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', auth()->user()?->email) }}" required
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-heading focus:border-accent focus:outline-none">
                    <p class="mt-1 text-xs text-faint">Use this email to look up your license and change your server IP later.</p>
                </div>

                <div class="rounded-lg border border-line bg-surface-deep px-4 py-3 text-sm text-muted">
                    @if ((float) $amount <= 0)
                        This plan is free. No payment is needed. Your license key appears on the next page.
                    @elseif ($gateway === 'polar')
                        Payment: you will finish the payment on <span class="text-accent">Polar checkout</span>, then return to your order page.
                    @elseif ($gateway === 'demo')
                        Payment mode: <span class="text-accent">demo (instant test payment)</span>
                    @else
                        Payment method: <span class="text-accent">bank transfer</span>. You will get payment details on the next page.
                    @endif
                </div>

                <button type="submit" class="w-full rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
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
