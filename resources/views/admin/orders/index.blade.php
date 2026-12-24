@extends('layouts.admin')

@section('title', 'Orders — Admin')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Orders</h1>
        <div class="flex gap-2 text-sm">
            <a href="{{ route('admin.orders.index') }}" class="rounded-lg px-3 py-1.5 {{ $status ? 'text-muted hover:text-heading' : 'bg-chip text-heading' }}">All</a>
            @foreach (['pending', 'paid', 'cancelled'] as $tab)
                <a href="{{ route('admin.orders.index', ['status' => $tab]) }}"
                   class="rounded-lg px-3 py-1.5 capitalize {{ $status === $tab ? 'bg-chip text-heading' : 'text-muted hover:text-heading' }}">{{ $tab }}</a>
            @endforeach
        </div>
    </div>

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
                        <td class="px-4 py-3">{{ $order->customer_email }}</td>
                        <td class="px-4 py-3">{{ $order->plan->name }} ({{ $order->billing_cycle }})</td>
                        <td class="px-4 py-3">${{ number_format((float) $order->amount, 2) }}</td>
                        <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                        <td class="px-4 py-3 text-muted">{{ $order->created_at->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-accent hover:underline">View</a>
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
