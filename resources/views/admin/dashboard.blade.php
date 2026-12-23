@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-400">Store status, orders and licenses at a glance.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="rounded-lg bg-slate-800 px-3 py-1.5 hover:bg-slate-700">Pending orders</a>
            <a href="{{ route('admin.licenses.create') }}" class="rounded-lg bg-slate-800 px-3 py-1.5 hover:bg-slate-700">Issue license</a>
            <a href="{{ route('admin.plans.create') }}" class="rounded-lg bg-slate-800 px-3 py-1.5 hover:bg-slate-700">New plan</a>
            <a href="{{ route('admin.settings.edit') }}" class="rounded-lg bg-sky-500 px-3 py-1.5 font-semibold text-slate-950 hover:bg-sky-400">Settings</a>
        </div>
    </div>

    @if ($stats['pending_orders'] > 0 || $stats['expiring_soon'] > 0)
        <div class="mt-6 rounded-xl border border-amber-800 bg-amber-950/50 p-4 text-sm text-amber-100">
            <p class="font-semibold">Needs attention</p>
            <ul class="mt-1 list-inside list-disc text-amber-200">
                @if ($stats['pending_orders'] > 0)
                    <li>{{ $stats['pending_orders'] }} {{ \Illuminate\Support\Str::plural('order waits', $stats['pending_orders']) }} for payment. <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="underline">Open orders</a></li>
                @endif
                @if ($stats['expiring_soon'] > 0)
                    <li>{{ $stats['expiring_soon'] }} {{ \Illuminate\Support\Str::plural('license expires', $stats['expiring_soon']) }} in the next 30 days. <a href="{{ route('admin.licenses.index') }}" class="underline">Open licenses</a></li>
                @endif
            </ul>
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Revenue (paid)</p>
            <p class="mt-1 text-2xl font-bold">${{ number_format((float) $stats['revenue'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['paid_orders'] }} paid {{ \Illuminate\Support\Str::plural('order', $stats['paid_orders']) }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Pending orders</p>
            <p class="mt-1 text-2xl font-bold {{ $stats['pending_orders'] > 0 ? 'text-amber-300' : '' }}">{{ $stats['pending_orders'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Wait for payment or admin action</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Active licenses</p>
            <p class="mt-1 text-2xl font-bold text-emerald-300">{{ $stats['active_licenses'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['expiring_soon'] }} expire in 30 days</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Customer accounts</p>
            <p class="mt-1 text-2xl font-bold">{{ $stats['customers'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Normal users who can log in</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Active plans</p>
            <p class="mt-1 text-2xl font-bold">{{ $activePlans }}</p>
            <p class="mt-1 text-xs text-slate-500"><a href="{{ route('admin.plans.index') }}" class="text-sky-400 hover:underline">Manage plans</a></p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Payment gateway</p>
            <p class="mt-1 text-2xl font-bold capitalize">{{ config('billing.payment_gateway') }}</p>
            <p class="mt-1 text-xs text-slate-500">
                Polar token: {{ trim((string) config('billing.polar.access_token')) !== '' ? 'set' : 'not set' }}
                · Webhook secret: {{ trim((string) config('billing.polar.webhook_secret')) !== '' ? 'set' : 'not set' }}
            </p>
        </div>
    </div>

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
    <p class="mt-3 text-sm"><a href="{{ route('admin.orders.index') }}" class="text-sky-400 hover:underline">All orders →</a></p>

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
    <p class="mt-3 text-sm"><a href="{{ route('admin.licenses.index') }}" class="text-sky-400 hover:underline">All licenses →</a></p>
@endsection
