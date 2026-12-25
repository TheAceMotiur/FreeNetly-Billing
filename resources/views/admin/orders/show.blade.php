@extends('layouts.admin')

@section('title', 'Order '.$order->order_number.' — Admin')

@section('content')
    <a href="{{ route('admin.orders.index') }}" class="text-sm text-muted hover:text-heading">← Back to orders</a>
    <h1 class="mt-2 text-2xl font-bold">Order {{ $order->order_number }}</h1>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-line bg-surface p-6 lg:col-span-2">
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
                    <dd class="font-medium">{{ $order->customer_name }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Email</dt>
                    <dd class="font-medium">{{ $order->customer_email }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Status</dt>
                    <dd class="font-medium capitalize">{{ $order->status }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Payment method</dt>
                    <dd class="font-medium capitalize">{{ $order->payment_method }}</dd>
                </div>
                @if ($order->polar_order_id || $order->polar_subscription_id || $order->polar_checkout_id)
                    <div class="sm:col-span-2">
                        <dt class="text-muted">Polar IDs</dt>
                        <dd class="space-y-0.5 font-mono text-xs text-body">
                            @if ($order->polar_checkout_id)<div>checkout: {{ $order->polar_checkout_id }}</div>@endif
                            @if ($order->polar_order_id)<div>order: {{ $order->polar_order_id }}</div>@endif
                            @if ($order->polar_subscription_id)<div>subscription: {{ $order->polar_subscription_id }}</div>@endif
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="text-muted">Created</dt>
                    <dd class="font-medium">{{ $order->created_at->format('Y-m-d H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Paid at</dt>
                    <dd class="font-medium">{{ $order->paid_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                @if ((float) $order->refund_amount > 0)
                    <div>
                        <dt class="text-muted">Refunded</dt>
                        <dd class="font-medium">${{ number_format((float) $order->refund_amount, 2) }} on {{ $order->refunded_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    @if ($order->polar_refund_id)
                        <div class="sm:col-span-2">
                            <dt class="text-muted">Polar refund ID</dt>
                            <dd class="font-mono text-xs text-body">{{ $order->polar_refund_id }}</dd>
                        </div>
                    @endif
                @endif
            </dl>

            @if ($order->notes)
                <p class="mt-4 text-sm text-muted">Notes: {{ $order->notes }}</p>
            @endif

            @if ($order->license)
                <div class="mt-6 rounded-lg border border-success/30 bg-success/10 p-4">
                    <p class="text-sm text-success">License</p>
                    <p class="mt-1 font-mono text-lg font-bold">{{ $order->license->license_key }}</p>
                    <p class="mt-1 text-sm text-success">
                        {{ ucfirst($order->license->status) }}
                        · {{ $order->license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}
                        · {{ $order->license->activations->count() }}/{{ $order->license->max_ips }} IPs
                    </p>
                    <a href="{{ route('admin.licenses.show', $order->license) }}" class="mt-2 inline-block text-sm text-accent hover:underline">Manage license →</a>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            @if ($order->isPending())
                <form method="POST" action="{{ route('admin.orders.pay', $order) }}" class="rounded-xl border border-line bg-surface p-5">
                    @csrf
                    <h2 class="font-semibold">Mark as paid</h2>
                    <p class="mt-1 text-xs text-muted">This issues the license key for this order.</p>
                    <textarea name="notes" rows="2" placeholder="Optional note (e.g. payment reference)"
                              class="mt-3 w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-sm focus:border-accent focus:outline-none"></textarea>
                    <button type="submit" class="mt-3 w-full rounded-lg bg-success px-4 py-2 font-semibold text-on-accent hover:bg-success-strong">
                        Mark paid and issue license
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="rounded-xl border border-line bg-surface p-5">
                    @csrf
                    <h2 class="font-semibold">Cancel order</h2>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
                        Cancel order
                    </button>
                </form>
            @elseif ($order->isPaid())
                @php $remaining = max(0, round((float) $order->amount - (float) $order->refund_amount, 2)); @endphp
                @if ($order->polar_order_id && $remaining > 0)
                    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="rounded-xl border border-line bg-surface p-5" onsubmit="return confirm('Create this refund in Polar? This sends money back to the customer.');">
                        @csrf
                        <h2 class="font-semibold">Refund in Polar</h2>
                        <p class="mt-1 text-xs text-muted">Refundable now: ${{ number_format($remaining, 2) }} (net, without tax). A full refund also marks this order refunded, revokes the license and cancels the subscription in Polar.</p>
                        <label for="refund_amount" class="mt-3 block text-xs text-muted">Amount (USD)</label>
                        <input id="refund_amount" name="amount" type="number" step="0.01" min="0.01" max="{{ $remaining }}" value="{{ old('amount', $remaining) }}" required
                               class="mt-1 w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-sm focus:border-accent focus:outline-none">
                        <label for="refund_reason" class="mt-3 block text-xs text-muted">Reason</label>
                        <select id="refund_reason" name="reason" class="mt-1 w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-sm focus:border-accent focus:outline-none">
                            @foreach (['customer_request' => 'Customer request', 'duplicate' => 'Duplicate', 'fraudulent' => 'Fraudulent', 'service_disruption' => 'Service disruption', 'satisfaction_guarantee' => 'Satisfaction guarantee', 'other' => 'Other'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('reason', 'customer_request') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label for="refund_comment" class="mt-3 block text-xs text-muted">Note (optional)</label>
                        <textarea id="refund_comment" name="comment" rows="2" class="mt-1 w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-sm focus:border-accent focus:outline-none">{{ old('comment') }}</textarea>
                        <button type="submit" class="mt-3 w-full rounded-lg bg-accent-bg px-4 py-2 font-semibold text-on-accent hover:bg-accent-bg-hover">
                            Refund in Polar
                        </button>
                    </form>
                @elseif (! $order->polar_order_id)
                    <div class="rounded-xl border border-line bg-surface p-5 text-sm text-muted">
                        Refunds need a Polar order ID. This order was not paid through Polar.
                    </div>
                @endif

                @if ($order->polar_subscription_id)
                    <form method="POST" action="{{ route('admin.orders.sync-polar', $order) }}" class="rounded-xl border border-line bg-surface p-5">
                        @csrf
                        <h2 class="font-semibold">Refresh from Polar</h2>
                        <p class="mt-1 text-xs text-muted">Read the subscription from Polar and update the license end date to the current period end.</p>
                        <button type="submit" class="mt-3 w-full rounded-lg border border-line-strong px-4 py-2 text-sm text-body hover:border-accent hover:text-heading">
                            Refresh subscription from Polar
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="rounded-xl border border-danger/30 bg-surface p-5" onsubmit="return confirm('Cancel this paid order? This also cancels the subscription in Polar and revokes the license.');">
                    @csrf
                    <h2 class="font-semibold text-danger">Cancel active order</h2>
                    <p class="mt-1 text-xs text-muted">This cancels the order, revokes its license and cancels the subscription in Polar now. Polar does not refund automatically.</p>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
                        Cancel order and subscription
                    </button>
                </form>
            @elseif ($order->status === 'refunded')
                <div class="rounded-xl border border-line bg-surface p-5 text-sm text-muted">
                    This order was refunded in Polar. The license is revoked.
                </div>
                @if ($order->polar_subscription_id)
                    <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" class="rounded-xl border border-danger/30 bg-surface p-5">
                        @csrf
                        <h2 class="font-semibold text-danger">Retry subscription cancel</h2>
                        <p class="mt-1 text-xs text-muted">Use this if the subscription in Polar is still active after the refund.</p>
                        <button type="submit" class="mt-3 w-full rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
                            Cancel subscription in Polar
                        </button>
                    </form>
                @endif
            @elseif ($order->status === 'cancelled')
                <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" class="rounded-xl border border-danger/30 bg-surface p-5" onsubmit="return confirm('Delete this cancelled order? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <h2 class="font-semibold text-danger">Delete cancelled order</h2>
                    <p class="mt-1 text-xs text-muted">This removes the order and its license record from the database. This cannot be undone.</p>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
                        Delete order
                    </button>
                </form>
            @else
                <div class="rounded-xl border border-line bg-surface p-5 text-sm text-muted">
                    This order is {{ $order->status }}. No action is needed.
                </div>
            @endif
        </div>
    </div>
@endsection
