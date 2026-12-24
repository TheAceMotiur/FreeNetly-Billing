@extends('layouts.account')

@section('title', 'Account Overview — FreeNetly')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="squares" class="h-3.5 w-3.5" /> Dashboard</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Hello, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-muted">Review your licenses, activations and orders in one place.</p>
        </div>
        <a href="{{ route('pricing') }}" class="btn btn-primary">
            <x-icon name="credit-card" class="h-4 w-4" /> Buy a license
        </a>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Active licenses</p>
                <p class="mt-1.5 text-2xl font-bold text-success">{{ $stats['active_licenses'] }}</p>
            </div>
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-success/20 bg-success/10 text-success">
                <x-icon name="shield-check" class="h-5 w-5" />
            </span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">All licenses</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">{{ $stats['licenses'] }}</p>
            </div>
            <span class="icon-tile"><x-icon name="key" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Orders</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">{{ $stats['orders'] }}</p>
            </div>
            <span class="icon-tile"><x-icon name="receipt-percent" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Total paid</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">${{ number_format((float) $stats['spent'], 2) }}</p>
            </div>
            <span class="icon-tile"><x-icon name="wallet" class="h-5 w-5" /></span>
        </div>
    </div>

    <section class="mt-10">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-lg font-semibold text-heading">
                <x-icon name="key" class="h-5 w-5 text-accent" /> My licenses
            </h2>
            <a href="{{ route('account.licenses') }}" class="link inline-flex items-center gap-1 text-sm">View all licenses <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        @if ($licenses->isEmpty())
            <div class="card mt-4 flex flex-wrap items-center justify-between gap-3 p-5 text-sm text-muted">
                <span>No license uses this email yet.</span>
                <a href="{{ route('pricing') }}" class="link">See plans</a>
            </div>
        @else
            <div class="mt-4 grid gap-4">
                @foreach ($licenses as $license)
                    @include('account._license-card', ['license' => $license])
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-10">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 text-lg font-semibold text-heading">
                <x-icon name="receipt-percent" class="h-5 w-5 text-accent" /> My orders
            </h2>
            <a href="{{ route('account.orders') }}" class="link inline-flex items-center gap-1 text-sm">View all orders <x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        @if ($orders->isEmpty())
            <div class="card mt-4 flex flex-wrap items-center justify-between gap-3 p-5 text-sm text-muted">
                <span>No orders use this email yet.</span>
                <a href="{{ route('pricing') }}" class="link">See plans</a>
            </div>
        @else
            <div class="table-wrap mt-4">
                <table class="w-full text-left text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-4 py-3">Order</th>
                            <th class="px-4 py-3">Plan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($orders as $order)
                            <tr class="transition hover:bg-hover">
                                <td class="px-4 py-3 font-mono text-xs text-body-strong">{{ $order->order_number }}</td>
                                <td class="px-4 py-3 text-body">{{ $order->plan->name }} — {{ \App\Models\Plan::cycleLabel($order->billing_cycle) }}</td>
                                <td class="px-4 py-3 capitalize text-body">{{ $order->status }}</td>
                                <td class="px-4 py-3 font-medium text-body-strong">${{ number_format((float) $order->amount, 2) }}</td>
                                <td class="px-4 py-3 text-muted">{{ $order->created_at?->format('Y-m-d') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('orders.show', $order->order_number) }}" class="link">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card mt-10 p-6">
        <div class="flex items-start gap-4">
            <span class="icon-tile"><x-icon name="lifebuoy" class="h-5 w-5" /></span>
            <div class="min-w-0">
                <h2 class="text-lg font-semibold text-heading">Need help?</h2>
                <p class="mt-1 text-sm text-muted">Read the guides, or open a support ticket with your order number.</p>
                <div class="mt-4 flex flex-wrap gap-3 text-sm">
                    <a href="{{ route('account.tickets.index') }}" class="btn btn-primary btn-sm"><x-icon name="lifebuoy" class="h-4 w-4" /> Support tickets</a>
                    <a href="{{ route('docs.show', 'activation') }}" class="btn btn-secondary btn-sm"><x-icon name="key" class="h-4 w-4" /> Activation guide</a>
                    <a href="{{ route('faq') }}" class="btn btn-secondary btn-sm"><x-icon name="question-mark-circle" class="h-4 w-4" /> FAQ</a>
                    <a href="{{ route('contact') }}" class="btn btn-secondary btn-sm"><x-icon name="envelope" class="h-4 w-4" /> Contact support</a>
                </div>
            </div>
        </div>
    </section>
@endsection
