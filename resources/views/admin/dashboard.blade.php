@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="squares" class="h-3.5 w-3.5" /> Admin</p>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-heading">Dashboard</h1>
            <p class="mt-1 text-sm text-muted">Store status, orders and licenses at a glance.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-secondary btn-sm"><x-icon name="clock" class="h-4 w-4" /> Pending orders</a>
            <a href="{{ route('admin.licenses.create') }}" class="btn btn-secondary btn-sm"><x-icon name="plus-circle" class="h-4 w-4" /> Issue license</a>
            <a href="{{ route('admin.plans.create') }}" class="btn btn-secondary btn-sm"><x-icon name="plus-circle" class="h-4 w-4" /> New plan</a>
            <a href="{{ route('admin.settings.edit') }}" class="btn btn-primary btn-sm"><x-icon name="cog" class="h-4 w-4" /> Settings</a>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-2 text-sm">
        <span class="text-muted">Report range:</span>
        @foreach ($ranges as $key => $label)
            <a href="{{ route('admin.dashboard', ['range' => $key]) }}"
               class="rounded-lg px-3 py-1.5 {{ $range === $key ? 'bg-chip text-heading' : 'text-muted hover:text-heading' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($stats['pending_orders'] > 0 || $stats['expiring_soon'] > 0 || $stats['open_tickets'] > 0)
        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-warning/30 bg-warning/10 p-4 text-sm text-warning">
            <x-icon name="exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-warning" />
            <div>
                <p class="font-semibold text-warning">Needs attention</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-warning/90">
                    @if ($stats['pending_orders'] > 0)
                        <li>{{ $stats['pending_orders'] }} {{ \Illuminate\Support\Str::plural('order waits', $stats['pending_orders']) }} for payment. <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="underline">Open orders</a></li>
                    @endif
                    @if ($stats['expiring_soon'] > 0)
                        <li>{{ $stats['expiring_soon'] }} {{ \Illuminate\Support\Str::plural('license expires', $stats['expiring_soon']) }} in the next 30 days. <a href="{{ route('admin.licenses.index') }}" class="underline">Open licenses</a></li>
                    @endif
                    @if ($stats['open_tickets'] > 0)
                        <li>{{ $stats['open_tickets'] }} {{ \Illuminate\Support\Str::plural('support ticket waits', $stats['open_tickets']) }} for a reply. <a href="{{ route('admin.tickets.index', ['status' => 'open']) }}" class="underline">Open tickets</a></li>
                    @endif
                </ul>
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Revenue ({{ $rangeLabel }})</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">${{ number_format((float) $stats['revenue'], 2) }}</p>
                <p class="mt-1 text-xs text-faint">{{ $stats['paid_orders'] }} paid {{ \Illuminate\Support\Str::plural('order', $stats['paid_orders']) }} in range</p>
            </div>
            <span class="icon-tile"><x-icon name="chart-bar" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Pending orders</p>
                <p class="mt-1.5 text-2xl font-bold {{ $stats['pending_orders'] > 0 ? 'text-warning' : 'text-heading' }}">{{ $stats['pending_orders'] }}</p>
                <p class="mt-1 text-xs text-faint">Wait for payment or admin action</p>
            </div>
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-warning/20 bg-warning/10 text-warning">
                <x-icon name="clock" class="h-5 w-5" />
            </span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Active licenses</p>
                <p class="mt-1.5 text-2xl font-bold text-success">{{ $stats['active_licenses'] }}</p>
                <p class="mt-1 text-xs text-faint">{{ $stats['expiring_soon'] }} expire in 30 days</p>
            </div>
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-success/20 bg-success/10 text-success">
                <x-icon name="shield-check" class="h-5 w-5" />
            </span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Customer accounts</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">{{ $stats['customers'] }}</p>
                <p class="mt-1 text-xs text-faint">{{ $stats['new_customers'] }} new in {{ strtolower($rangeLabel) }}</p>
            </div>
            <span class="icon-tile"><x-icon name="users" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Active plans</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">{{ $activePlans }}</p>
                <p class="mt-1 text-xs text-faint"><a href="{{ route('admin.plans.index') }}" class="link">Manage plans</a></p>
            </div>
            <span class="icon-tile"><x-icon name="tag" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-muted">Open support tickets</p>
                <p class="mt-1.5 text-2xl font-bold {{ $stats['open_tickets'] > 0 ? 'text-warning' : 'text-heading' }}">{{ $stats['open_tickets'] }}</p>
                <p class="mt-1 text-xs text-faint"><a href="{{ route('admin.tickets.index') }}" class="link">Manage tickets</a></p>
            </div>
            <span class="icon-tile"><x-icon name="lifebuoy" class="h-5 w-5" /></span>
        </div>
        <div class="stat-card">
            <div>
                @php
                    $polarMode = config('billing.payment_gateway') === 'polar_live' ? 'live' : 'sandbox';
                    $polarConfig = (array) config('billing.polar.'.$polarMode, []);
                @endphp
                <p class="text-sm text-muted">Payment gateway</p>
                <p class="mt-1.5 text-2xl font-bold text-heading">{{ $polarMode === 'live' ? 'Polar Live' : 'Polar Sandbox' }}</p>
                <p class="mt-1 text-xs text-faint">
                    Polar token: {{ trim((string) ($polarConfig['access_token'] ?? '')) !== '' ? 'set' : 'not set' }}
                    · Webhook secret: {{ trim((string) ($polarConfig['webhook_secret'] ?? '')) !== '' ? 'set' : 'not set' }}
                </p>
            </div>
            <span class="icon-tile"><x-icon name="credit-card" class="h-5 w-5" /></span>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="card p-5">
            <h2 class="flex items-center gap-2 text-lg font-semibold text-heading"><x-icon name="chart-bar" class="h-5 w-5 text-accent" /> Revenue by month</h2>
            <p class="mt-1 text-xs text-faint">Paid orders in the last 6 months.</p>
            <div class="mt-4 space-y-3">
                @foreach ($monthlyRevenue as $month)
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-muted">{{ $month['label'] }}</span>
                            <span class="font-medium text-body-strong">${{ number_format($month['total'], 2) }}</span>
                        </div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-chip">
                            <div class="h-full rounded-full bg-accent" style="width: {{ $month['total'] > 0 ? max(2, round($month['total'] / $maxMonthly * 100)) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card p-5">
            <h2 class="flex items-center gap-2 text-lg font-semibold text-heading"><x-icon name="tag" class="h-5 w-5 text-accent" /> Top plans by revenue</h2>
            <p class="mt-1 text-xs text-faint">{{ $rangeLabel }}.</p>
            @if ($topPlans->isEmpty())
                <p class="mt-4 text-sm text-muted">No paid orders in this range.</p>
            @else
                <div class="mt-4 divide-y divide-line text-sm">
                    @foreach ($topPlans as $row)
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <div>
                                <p class="font-medium text-body-strong">{{ $row['name'] }}</p>
                                <p class="text-xs text-faint">{{ $row['orders'] }} paid {{ \Illuminate\Support\Str::plural('order', $row['orders']) }}</p>
                            </div>
                            <span class="font-semibold text-body-strong">${{ number_format($row['total'], 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="mt-10 flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-lg font-semibold text-heading"><x-icon name="shopping-bag" class="h-5 w-5 text-accent" /> Recent orders</h2>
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
            <tbody class="divide-y divide-line">
                @forelse ($recentOrders as $order)
                    <tr class="transition hover:bg-hover">
                        <td class="px-4 py-3 font-mono text-xs text-body-strong">{{ $order->order_number }}</td>
                        <td class="px-4 py-3 text-body">{{ $order->customer_email }}</td>
                        <td class="px-4 py-3 text-body">{{ $order->plan->name }} ({{ $order->billing_cycle }})</td>
                        <td class="px-4 py-3 font-medium text-body-strong">${{ number_format((float) $order->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize text-body">{{ $order->status }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="link">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-muted">No orders yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-10 flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2 text-lg font-semibold text-heading"><x-icon name="key" class="h-5 w-5 text-accent" /> Recent licenses</h2>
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
            <tbody class="divide-y divide-line">
                @forelse ($recentLicenses as $license)
                    @php
                        $status = $license->isExpired() ? 'expired' : $license->status;
                        $statusClass = match ($status) {
                            'active' => 'border-success/30 bg-success/10 text-success',
                            'expired' => 'border-warning/30 bg-warning/10 text-warning',
                            default => 'border-line-strong bg-chip text-body',
                        };
                    @endphp
                    <tr class="transition hover:bg-hover">
                        <td class="px-4 py-3 font-mono text-xs text-body-strong">{{ $license->license_key }}</td>
                        <td class="px-4 py-3 text-body">{{ $license->customer_email }}</td>
                        <td class="px-4 py-3 text-body">{{ $license->plan->name }}</td>
                        <td class="px-4 py-3"><span class="badge capitalize {{ $statusClass }}">{{ $status }}</span></td>
                        <td class="px-4 py-3 text-body">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.licenses.show', $license) }}" class="link">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-muted">No licenses yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
