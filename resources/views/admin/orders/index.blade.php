@extends('layouts.admin')

@section('title', 'Orders — Admin')

@section('content')
    @php
        $query = array_filter([
            'status' => $status,
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'plan_id' => $filters['plan_id'],
            'from' => $filters['from'],
            'to' => $filters['to'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Orders</h1>
            <p class="mt-1 text-sm text-muted">{{ $summary['count'] }} {{ \Illuminate\Support\Str::plural('order', $summary['count']) }} · ${{ number_format($summary['paid_total'], 2) }} paid</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('admin.orders.index', array_filter(['status' => $status])) }}" class="rounded-lg px-3 py-1.5 {{ $status ? 'text-muted hover:text-heading' : 'bg-chip text-heading' }}">All</a>
            @foreach (['pending', 'paid', 'cancelled', 'refunded'] as $tab)
                <a href="{{ route('admin.orders.index', array_filter(['status' => $tab] + $query)) }}"
                   class="rounded-lg px-3 py-1.5 capitalize {{ $status === $tab ? 'bg-chip text-heading' : 'text-muted hover:text-heading' }}">{{ $tab }}</a>
            @endforeach
            <a href="{{ route('admin.orders.export', $query) }}" class="rounded-lg border border-line-strong px-3 py-1.5 font-medium text-body hover:border-accent hover:text-heading">
                Export CSV
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="mt-5 flex flex-wrap items-end gap-3 rounded-xl border border-line bg-surface p-4 text-sm">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="min-w-52 flex-1">
            <label for="q" class="mb-1 block text-xs text-muted">Search</label>
            <input id="q" name="q" type="text" value="{{ $filters['q'] }}" placeholder="Order number, name or email"
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>
        <div>
            <label for="plan_id" class="mb-1 block text-xs text-muted">Plan</label>
            <select id="plan_id" name="plan_id" class="rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                <option value="">All plans</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected($filters['plan_id'] === $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="mb-1 block text-xs text-muted">From</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] }}"
                   class="rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>
        <div>
            <label for="to" class="mb-1 block text-xs text-muted">To</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] }}"
                   class="rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>
        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2 font-semibold text-on-accent hover:bg-accent-bg-hover">Apply</button>
        @if ($query)
            <a href="{{ route('admin.orders.index') }}" class="px-2 py-2 text-muted hover:text-heading">Clear</a>
        @endif
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3">Order</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $order->order_number }}</td>
                        <td class="px-4 py-3">
                            <span class="block text-body">{{ $order->customer_email }}</span>
                            @if ($order->customer_name)
                                <span class="block text-xs text-muted">{{ $order->customer_name }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $order->plan->name }} ({{ $order->billing_cycle }})</td>
                        <td class="px-4 py-3">${{ number_format((float) $order->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                        <td class="px-4 py-3 text-muted">{{ $order->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-accent hover:underline">View</a>
                                @if ($order->status === 'cancelled')
                                    <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm('Delete this cancelled order? This cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-danger hover:underline">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-muted">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
