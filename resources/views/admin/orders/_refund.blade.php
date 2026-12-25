@php
    $remaining = max(0, round((float) $order->amount - (float) $order->refund_amount, 2));
@endphp

@if ($order->polar_order_id && $remaining > 0)
    <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="rounded-xl border border-line bg-surface p-5" onsubmit="return confirm('Create this refund in Polar? This sends money back to the customer.');">
        @csrf
        <h2 class="font-semibold">Refund in Polar</h2>
        <p class="mt-1 text-xs text-muted">Refundable now: ${{ number_format($remaining, 2) }} (net, without tax). A full refund marks the order refunded, revokes the license and cancels the subscription in Polar. A cancel alone does not refund money.</p>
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
