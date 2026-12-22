@extends('layouts.admin')

@section('title', 'Order '.$order->order_number.' — Admin')

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to orders</a>
    <h1 class="mt-2 text-2xl font-bold">Order {{ $order->order_number }}</h1>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-6 lg:col-span-2">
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
                    <dd class="font-medium">{{ $order->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Email</dt>
                    <dd class="font-medium">{{ $order->customer_email }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Status</dt>
                    <dd class="font-medium capitalize">{{ $order->status }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Payment method</dt>
                    <dd class="font-medium capitalize">{{ $order->payment_method }}</dd>
                </div>
                @if ($order->polar_order_id || $order->polar_subscription_id || $order->polar_checkout_id)
                    <div class="sm:col-span-2">
                        <dt class="text-slate-400">Polar IDs</dt>
                        <dd class="space-y-0.5 font-mono text-xs text-slate-300">
                            @if ($order->polar_checkout_id)<div>checkout: {{ $order->polar_checkout_id }}</div>@endif
                            @if ($order->polar_order_id)<div>order: {{ $order->polar_order_id }}</div>@endif
                            @if ($order->polar_subscription_id)<div>subscription: {{ $order->polar_subscription_id }}</div>@endif
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="text-slate-400">Created</dt>
                    <dd class="font-medium">{{ $order->created_at->format('Y-m-d H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Paid at</dt>
                    <dd class="font-medium">{{ $order->paid_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
            </dl>

            @if ($order->notes)
                <p class="mt-4 text-sm text-slate-400">Notes: {{ $order->notes }}</p>
            @endif

            @if ($order->license)
                <div class="mt-6 rounded-lg border border-emerald-800 bg-emerald-950 p-4">
                    <p class="text-sm text-emerald-200">License</p>
                    <p class="mt-1 font-mono text-lg font-bold">{{ $order->license->license_key }}</p>
                    <p class="mt-1 text-sm text-emerald-200">
                        {{ ucfirst($order->license->status) }}
                        · {{ $order->license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}
                        · {{ $order->license->activations->count() }}/{{ $order->license->max_ips }} IPs
                    </p>
                    <a href="{{ route('admin.licenses.show', $order->license) }}" class="mt-2 inline-block text-sm text-sky-300 hover:underline">Manage license →</a>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            @if ($order->isPending())
                <form method="POST" action="{{ route('admin.orders.pay', $order) }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                    @csrf
                    <h2 class="font-semibold">Mark as paid</h2>
                    <p class="mt-1 text-xs text-slate-400">This issues the license key for this order.</p>
                    <textarea name="notes" rows="2" placeholder="Optional note (e.g. bank reference)"
                              class="mt-3 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm focus:border-sky-500 focus:outline-none"></textarea>
                    <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-500 px-4 py-2 font-semibold text-slate-950 hover:bg-emerald-400">
                        Mark paid and issue license
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                    @csrf
                    <h2 class="font-semibold">Cancel order</h2>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-rose-700 px-4 py-2 text-sm text-rose-300 hover:bg-rose-950">
                        Cancel order
                    </button>
                </form>
            @else
                <div class="rounded-xl border border-slate-800 bg-slate-900 p-5 text-sm text-slate-400">
                    This order is {{ $order->status }}. No action is needed.
                </div>
            @endif
        </div>
    </div>
@endsection
