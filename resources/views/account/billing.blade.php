@extends('layouts.account')

@section('title', 'Billing — OneNetly')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="credit-card" class="h-3.5 w-3.5" /> Billing</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Billing and renewals</h1>
            <p class="mt-1 text-sm text-muted">See the next renewal, open invoices and manage the payment method in the Polar customer portal.</p>
        </div>
        <form method="POST" action="{{ route('account.billing.portal') }}">
            @csrf
            <button type="submit" class="btn btn-primary">
                <x-icon name="credit-card" class="h-4 w-4" /> Manage billing in Polar
            </button>
        </form>
    </div>

    @if ($nextRenewal)
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Next renewal</p>
                <p class="mt-1 text-lg font-semibold text-heading">{{ $nextRenewal->expires_at?->format('Y-m-d') }}</p>
                <p class="mt-1 text-sm text-muted">
                    {{ $nextRenewal->plan->name }} — {{ \App\Models\Plan::cycleLabel($nextRenewal->order?->billing_cycle ?? 'monthly') }}
                </p>
            </div>
            <span class="badge border-accent/30 bg-accent/10 text-accent">{{ ucfirst($nextRenewal->status) }}</span>
        </div>
    @else
        <div class="card mt-6 p-5 text-sm text-muted">
            No paid subscription is active now. <a href="{{ route('pricing') }}" class="link">See plans</a>
        </div>
    @endif

    <h2 class="mt-8 text-lg font-semibold text-heading">Licenses</h2>

    @if ($licenses->isEmpty())
        <div class="card mt-3 flex flex-wrap items-center justify-between gap-3 p-5 text-sm text-muted">
            <span>No license uses this email yet.</span>
            <a href="{{ route('pricing') }}" class="link">See plans</a>
        </div>
    @else
        <div class="table-wrap mt-3">
            <table class="w-full text-left text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Plan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Cycle</th>
                        <th class="px-4 py-3">Renews / ends</th>
                        <th class="px-4 py-3">Servers</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($licenses as $license)
                        <tr>
                            <td class="px-4 py-3 text-body">{{ $license->plan->name }}</td>
                            <td class="px-4 py-3 capitalize text-body">{{ $license->status }}</td>
                            <td class="px-4 py-3 text-body">{{ \App\Models\Plan::cycleLabel($license->order?->billing_cycle ?? 'monthly') }}</td>
                            <td class="px-4 py-3 text-muted">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
                            <td class="px-4 py-3 text-body">{{ $license->activations->count() }} / {{ $license->max_ips }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="mt-8 text-lg font-semibold text-heading">Invoices and orders</h2>

    @if ($orders->isEmpty())
        <div class="card mt-3 p-5 text-sm text-muted">No orders use this email yet.</div>
    @else
        <div class="table-wrap mt-3">
            <table class="w-full text-left text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($orders as $order)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-body-strong">{{ $order->order_number }}</td>
                            <td class="px-4 py-3 capitalize text-body">{{ $order->status }}</td>
                            <td class="px-4 py-3 text-body-strong">${{ number_format((float) $order->amount, 2) }}</td>
                            <td class="px-4 py-3 text-muted">{{ $order->created_at?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('orders.show', $order->order_number) }}" class="link">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <p class="mt-4 text-xs text-faint">
        Polar is the merchant of record. Invoice emails and receipts come from Polar. The button above opens the Polar customer portal for card updates, invoices, cancel and resume.
    </p>
@endsection
