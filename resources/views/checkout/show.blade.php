@extends('layouts.app')

@section('title', 'Order '.$order->order_number.' — FreeNetly')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold">Order {{ $order->order_number }}</h1>
        <p class="mt-1 text-sm text-muted">Keep this page link or your order number.</p>

        <div class="mt-6 rounded-xl border border-line bg-surface p-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted">Plan</dt>
                    <dd class="font-medium">{{ $order->plan->name }} — {{ \App\Models\Plan::cycleLabel($order->billing_cycle) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Amount</dt>
                    <dd class="font-medium">${{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Customer</dt>
                    <dd class="font-medium">{{ $order->customer_name }} ({{ $order->customer_email }})</dd>
                </div>
                <div>
                    <dt class="text-muted">Status</dt>
                    <dd>
                        @php
                            $badge = match ($order->status) {
                                'paid' => 'bg-success/15 text-success',
                                'pending' => 'bg-warning/15 text-warning',
                                default => 'bg-chip text-body',
                            };
                        @endphp
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold uppercase {{ $badge }}">{{ $order->status }}</span>
                    </dd>
                </div>
            </dl>

            @if ($order->isPaid() && $order->license)
                <div class="mt-6 rounded-lg border border-success/30 bg-success/10 p-5">
                    <p class="text-sm text-success">Your license key</p>
                    <p class="mt-1 select-all font-mono text-xl font-bold tracking-wider text-heading">{{ $order->license->license_key }}</p>
                    <p class="mt-3 text-sm text-success">
                        Status: {{ $order->license->status }}
                        @if ($order->license->expires_at)
                            · Expires {{ $order->license->expires_at->format('Y-m-d') }}
                        @else
                            · Lifetime (no expiry)
                        @endif
                        · Up to {{ $order->license->max_ips }} {{ \Illuminate\Support\Str::plural('server IP', $order->license->max_ips) }}
                    </p>
                    <p class="mt-3 text-sm text-success">
                        View it, or change your server IP, at <a href="{{ route('licenses.index') }}" class="underline">My License</a>.
                    </p>
                </div>
            @elseif ($order->status === 'pending')
                @if ($polarReady)
                    <div class="mt-6 rounded-lg border border-line-strong bg-surface-deep p-5">
                        <p class="text-sm text-body">
                            @if ($order->polar_checkout_id)
                                We have not received the payment confirmation from Polar yet. If you did not finish the payment, you can pay now. Otherwise this page will show your key after the webhook arrives.
                            @else
                                Pay for this order on Polar checkout. After payment, Polar confirms the order and your license key appears here.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('orders.pay', $order->order_number) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
                                Pay ${{ number_format((float) $order->amount, 2) }} with Polar
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mt-6 rounded-lg border border-line-strong bg-surface-deep p-5 text-sm text-muted">
                        Polar checkout is not ready for this order yet. Contact support if you have a question.
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-lg border border-line-strong bg-surface-deep p-5 text-sm text-muted">
                    This order is {{ $order->status }}. Contact support if you have a question.
                </div>
            @endif

            @if ($order->notes)
                <p class="mt-4 text-xs text-faint">Note: {{ $order->notes }}</p>
            @endif

            @if ($order->isPending() && $polarReady)
                <p class="mt-4 text-xs text-faint">Refresh this page after Polar sends the payment confirmation.</p>
            @endif
        </div>
    </div>
@endsection
