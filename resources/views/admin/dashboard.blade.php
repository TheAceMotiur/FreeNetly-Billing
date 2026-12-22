@extends('layouts.admin')

@section('title', 'Dashboard — Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Dashboard</h1>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('admin.orders.index') }}" class="rounded-lg bg-slate-800 px-3 py-1.5 hover:bg-slate-700">Orders</a>
            <a href="{{ route('admin.licenses.create') }}" class="rounded-lg bg-slate-800 px-3 py-1.5 hover:bg-slate-700">Issue license</a>
            <a href="{{ route('admin.plans.create') }}" class="rounded-lg bg-slate-800 px-3 py-1.5 hover:bg-slate-700">New plan</a>
            <a href="{{ route('admin.settings.edit') }}" class="rounded-lg bg-sky-500 px-3 py-1.5 font-semibold text-slate-950 hover:bg-sky-400">Settings</a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Paid orders</p>
            <p class="mt-1 text-2xl font-bold">{{ $stats['paid_orders'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Pending orders</p>
            <p class="mt-1 text-2xl font-bold">{{ $stats['pending_orders'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Active licenses</p>
            <p class="mt-1 text-2xl font-bold">{{ $stats['active_licenses'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Revenue (paid)</p>
            <p class="mt-1 text-2xl font-bold">${{ number_format((float) $stats['revenue'], 2) }}</p>
        </div>
    </div>

    <p class="mt-3 text-xs text-slate-500">
        Payment gateway: <span class="text-slate-300">{{ config('billing.payment_gateway') }}</span>
        · Active plans: <span class="text-slate-300">{{ $activePlans }}</span>
        · Polar token: <span class="text-slate-300">{{ trim((string) config('billing.polar.access_token')) !== '' ? 'set' : 'not set' }}</span>
        · Polar webhook secret: <span class="text-slate-300">{{ trim((string) config('billing.polar.webhook_secret')) !== '' ? 'set' : 'not set' }}</span>
    </p>

    <h2 class="mt-10 text-lg font-semibold">Recent orders</h2>
    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-slate-400">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($recentOrders as $order)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $order->order_number }}</td>
                        <td class="px-4 py-3">{{ $order->customer_email }}</td>
                        <td class="px-4 py-3">{{ $order->plan->name }} ({{ $order->billing_cycle }})</td>
                        <td class="px-4 py-3">${{ number_format((float) $order->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-sky-400 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mt-10 text-lg font-semibold">Recent licenses</h2>
    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-slate-400">
                <tr>
                    <th class="px-4 py-3">License key</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Expires</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($recentLicenses as $license)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $license->license_key }}</td>
                        <td class="px-4 py-3">{{ $license->customer_email }}</td>
                        <td class="px-4 py-3">{{ $license->plan->name }}</td>
                        <td class="px-4 py-3 capitalize">{{ $license->isExpired() ? 'expired' : $license->status }}</td>
                        <td class="px-4 py-3">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.licenses.show', $license) }}" class="text-sky-400 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">No licenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
