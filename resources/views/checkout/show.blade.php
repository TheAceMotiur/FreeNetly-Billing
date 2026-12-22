@extends('layouts.app')

@section('title', 'Order '.$order->order_number.' — FreeNetly Billing')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold">Order {{ $order->order_number }}</h1>
        <p class="mt-1 text-sm text-slate-400">Keep this page link or your order number.</p>

        <div class="mt-6 rounded-xl border border-slate-800 bg-slate-900 p-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-400">Plan</dt>
                    <dd class="font-medium">{{ $order->plan->name }} — {{ \App\Models\Plan::cycleLabel($order->billing_cycle) }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Amount</dt>
                    <dd class="font-medium">${{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Customer</dt>
                    <dd class="font-medium">{{ $order->customer_name }} ({{ $order->customer_email }})</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Status</dt>
                    <dd>
                        @php
                            $badge = match ($order->status) {
                                'paid' => 'bg-emerald-900 text-emerald-200',
                                'pending' => 'bg-amber-900 text-amber-200',
                                default => 'bg-slate-800 text-slate-300',
                            };
                        @endphp
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold uppercase {{ $badge }}">{{ $order->status }}</span>
                    </dd>
                </div>
            </dl>

            @if ($order->isPaid() && $order->license)
                <div class="mt-6 rounded-lg border border-emerald-700 bg-emerald-950 p-5">
                    <p class="text-sm text-emerald-200">Your license key</p>
                    <p class="mt-1 select-all font-mono text-xl font-bold tracking-wider text-white">{{ $order->license->license_key }}</p>
                    <p class="mt-3 text-sm text-emerald-200">
                        Status: {{ $order->license->status }}
                        @if ($order->license->expires_at)
                            · Expires {{ $order->license->expires_at->format('Y-m-d') }}
                        @else
                            · Lifetime (no expiry)
                        @endif
                        · Up to {{ $order->license->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $order->license->max_ips) }}
                    </p>
                    <p class="mt-3 text-sm text-emerald-200">
                        View it, or change your server IP, at <a href="{{ route('licenses.index') }}" class="underline">My License</a>.
                    </p>
                </div>
            @elseif ($order->status === 'pending')
                @if ($gateway === 'polar' && $polarReady)
                    <div class="mt-6 rounded-lg border border-slate-700 bg-slate-950 p-5">
                        <p class="text-sm text-slate-300">
                            @if ($order->polar_checkout_id)
                                We have not received the payment confirmation from Polar yet. If you did not finish the payment, you can pay now. Otherwise this page will show your key after the webhook arrives.
                            @else
                                Pay for this order on Polar checkout. After payment, Polar confirms the order and your license key appears here.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('orders.pay', $order->order_number) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
                                Pay ${{ number_format((float) $order->amount, 2) }} with Polar
                            </button>
                        </form>
                    </div>
                @elseif ($gateway === 'demo')
                    <div class="mt-6 rounded-lg border border-slate-700 bg-slate-950 p-5">
                        <p class="text-sm text-slate-300">Demo payment mode is on. Pay now to get your license key instantly.</p>
                        <form method="POST" action="{{ route('orders.pay', $order->order_number) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
                                Pay ${{ number_format((float) $order->amount, 2) }} now
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mt-6 rounded-lg border border-slate-700 bg-slate-950 p-5 text-sm">
                        <p class="font-semibold text-slate-200">Bank transfer details</p>
                        <dl class="mt-3 space-y-2 text-slate-300">
                            <div class="flex justify-between gap-4"><dt class="text-slate-400">Bank</dt><dd>{{ $bank['bank_name'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-400">Account name</dt><dd>{{ $bank['account_name'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-400">Account number</dt><dd class="font-mono">{{ $bank['account_number'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-400">Amount</dt><dd>${{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-slate-400">Payment note</dt><dd class="font-mono">{{ $order->order_number }}</dd></div>
                        </dl>
                        <p class="mt-3 text-slate-400">{{ $bank['instructions'] }}</p>
                        <p class="mt-3 text-slate-400">After we receive the payment, an admin marks the order as paid and your license key shows on this page.</p>
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-lg border border-slate-700 bg-slate-950 p-5 text-sm text-slate-400">
                    This order is {{ $order->status }}. Contact support if you have a question.
                </div>
            @endif

            @if ($order->notes)
                <p class="mt-4 text-xs text-slate-500">Note: {{ $order->notes }}</p>
            @endif

            @if ($order->isPending() && $gateway === 'polar' && $polarReady)
                <p class="mt-4 text-xs text-slate-500">Refresh this page after Polar sends the payment confirmation.</p>
            @endif
        </div>
    </div>
@endsection
