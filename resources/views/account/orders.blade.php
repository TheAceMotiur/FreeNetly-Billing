@extends('layouts.account')

@section('title', 'My orders')

@section('content')
    <div>
        <p class="eyebrow"><x-icon name="receipt-percent" class="h-3.5 w-3.5" /> Orders</p>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-white">My orders</h1>
        <p class="mt-1 text-sm text-slate-400">All orders that use {{ $user->email }}.</p>
    </div>

    @if ($orders->isEmpty())
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-6 text-sm text-slate-400">
            <span>No orders use this email yet.</span>
            <a href="{{ route('pricing') }}" class="link">See plans</a>
        </div>
    @else
        <div class="table-wrap mt-6">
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
                <tbody class="divide-y divide-white/[0.06]">
                    @foreach ($orders as $order)
                        <tr class="transition hover:bg-white/[0.03]">
                            <td class="px-4 py-3 font-mono text-xs text-slate-200">{{ $order->order_number }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $order->plan->name }} — {{ \App\Models\Plan::cycleLabel($order->billing_cycle) }}</td>
                            <td class="px-4 py-3 capitalize text-slate-300">{{ $order->status }}</td>
                            <td class="px-4 py-3 font-medium text-slate-200">${{ number_format((float) $order->amount, 2) }}</td>
                            <td class="px-4 py-3 text-slate-400">{{ $order->created_at?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('orders.show', $order->order_number) }}" class="link">Open</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
