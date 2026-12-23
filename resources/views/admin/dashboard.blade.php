@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="squares" class="h-3.5 w-3.5" /> Admin</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-white">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-400">Store status, orders and licenses at a glance.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-secondary btn-sm"><x-icon name="clock" class="h-4 w-4" /> Pending orders</a>
            <a href="{{ route('admin.licenses.create') }}" class="btn btn-secondary btn-sm"><x-icon name="plus-circle" class="h-4 w-4" /> Issue license</a>
            <a href="{{ route('admin.plans.create') }}" class="btn btn-secondary btn-sm"><x-icon name="plus-circle" class="h-4 w-4" /> New plan</a>
            <a href="{{ route('admin.settings.edit') }}" class="btn btn-primary btn-sm"><x-icon name="cog" class="h-4 w-4" /> Settings</a>
        </div>
    </div>

    @if ($stats['pending_orders'] > 0 || $stats['expiring_soon'] > 0)
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-100">
            <x-icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-300" />
            <div>
                <p class="font-semibold text-amber-200">Needs attention</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-amber-200/90">
                    @if ($stats['pending_orders'] > 0)
                        <li>{{ $stats['pending_orders'] }} {{ \Illuminate\Support\Str::plural('order waits', $stats['pending_orders']) }} for payment. <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="underline">Open orders</a></li>
                    @endif
                    @if ($stats['expiring_soon'] > 0)
                        <li>{{ $stats['expiring_soon'] }} {{ \Illuminate\Support\Str::plural('license expires', $stats['expiring_soon']) }} in the next 30 days. <a href="{{ route('admin.licenses.index') }}" class="underline">Open licenses</a></li>
                    @endif
                </ul>
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="stat-card">
            <div>
                <p class="text-sm text-slate-400">Revenue (paid)</p>
                <p class="mt-1.5 text-2xl font-bold text-white">${{ number_format((float) $stats['revenue'], 2) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['paid_orders'] }} paid {{ \Illuminate\Support\Str::plural('order', $stats['paid_orders']) }}</p>
            </div>
            <span class="icon-tile"><x-icon name="chart-bar" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-slate-400">Pending orders</p>
                <p class="mt-1.5 text-2xl font-bold {{ $stats['pending_orders'] > 0 ? 'text-amber-300' : 'text-white' }}">{{ $stats['pending_orders'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Wait for payment or admin action</p>
            </div>
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-400/20 bg-amber-400/10 text-amber-300">
                <x-icon name="clock" class="h-5 w-5" />
            </span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-slate-400">Active licenses</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-300">{{ $stats['active_licenses'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $stats['expiring_soon'] }} expire in 30 days</p>
            </div>
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emerald-400/20 bg-emerald-400/10 text-emerald-300">
                <x-icon name="shield-check" class="h-5 w-5" />
            </span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-slate-400">Customer accounts</p>
                <p class="mt-1.5 text-2xl font-bold text-white">{{ $stats['customers'] }}</p>
                <p class="mt-1 text-xs text-slate-500">Normal users who can log in</p>
            </div>
            <span class="icon-tile"><x-icon name="users" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-slate-400">Active plans</p>
                <p class="mt-1.5 text-2xl font-bold text-white">{{ $activePlans }}</p>
                <p class="mt-1 text-xs text-slate-500"><a href="{{ route('admin.plans.index') }}" class="link">Manage plans</a></p>
            </div>
            <span class="icon-tile"><x-icon name="tag" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-slate-400">Payment gateway</p>
                <p class="mt-1.5 text-2xl font-bold capitalize text-white">{{ config('billing.payment_gateway') }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    Polar token: {{ trim((string) config('billing.polar.access_token')) !== '' ? 'set' : 'not set' }}
                    · Webhook secret: {{ trim((string) config('billing.polar.webhook_secret')) !== '' ? 'set' : 'not set' }}
                </p>
            </div>
            <span class="icon-tile"><x-icon name="credit-card" class="h-5 w-5" /></span>
        </div>
    </div>

    <div class="mt-10 flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-lg font-semibold text-white"><x-icon name="shopping-bag" class="h-5 w-5 text-sky-400" /> Recent orders</h2>
        <a href="{{ route('admin.orders.index') }}" class="link inline-flex items-center gap-1 text-sm">All orders <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </div>
    <div class="table-wrap mt-4">
        <table class="w-full text-left text-sm">
            <thead class="table-head">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/[0.06]">
                @forelse ($recentOrders as $order)
                    <tr class="transition hover:bg-white/[0.03]">
                        <td class="px-4 py-3 font-mono text-xs text-slate-200">{{ $order->order_number }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $order->customer_email }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $order->plan->name }} ({{ $order->billing_cycle }})</td>
                        <td class="px-4 py-3 font-medium text-slate-200">${{ number_format((float) $order->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize text-slate-300">{{ $order->status }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="link">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-10 flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-lg font-semibold text-white"><x-icon name="key" class="h-5 w-5 text-sky-400" /> Recent licenses</h2>
        <a href="{{ route('admin.licenses.index') }}" class="link inline-flex items-center gap-1 text-sm">All licenses <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </div>
    <div class="table-wrap mt-4">
        <table class="w-full text-left text-sm">
            <thead class="table-head">
                <tr>
                    <th class="px-4 py-3">License key</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Expires</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-white/[0.06]">
                @forelse ($recentLicenses as $license)
                    @php
                        $status = $license->isExpired() ? 'expired' : $license->status;
                        $statusClass = match ($status) {
                            'active' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
                            'expired' => 'border-amber-500/30 bg-amber-500/10 text-amber-300',
                            default => 'border-slate-600 bg-slate-800 text-slate-300',
                        };
                    @endphp
                    <tr class="transition hover:bg-white/[0.03]">
                        <td class="px-4 py-3 font-mono text-xs text-slate-200">{{ $license->license_key }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $license->customer_email }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $license->plan->name }}</td>
                        <td class="px-4 py-3"><span class="badge capitalize {{ $statusClass }}">{{ $status }}</span></td>
                        <td class="px-4 py-3 text-slate-300">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.licenses.show', $license) }}" class="link">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No licenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
