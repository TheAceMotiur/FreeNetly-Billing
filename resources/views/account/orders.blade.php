@extends('layouts.account')

@section('title', 'My orders')

@section('content')
    <div>
        <h1 class="text-2xl font-bold">My orders</h1>
        <p class="mt-1 text-sm text-slate-400">All orders that use {{ $user->email }}.</p>
    </div>

    @if ($orders->isEmpty())
        <div class="mt-6 rounded-xl border border-slate-800 bg-slate-900 p-6 text-sm text-slate-400">
            No orders use this email yet. <a href="{{ route('pricing') }}" class="text-sky-400 hover:underline">See plans</a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Order</th>
                        <th class="px-4 py-3">Plan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($orders as $order)
                        <tr>
                            <td class="px-4 py-3 font-mono">{{ $order->order_number }}</td>
                            <td class="px-4 py-3">{{ $order->plan->name }} — {{ \App\Models\Plan::cycleLabel($order->billing_cycle) }}</td>
                            <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                            <td class="px-4 py-3">${{ number_format((float) $order->amount, 2) }}</td>
                            <td class="px-4 py-3 text-slate-400">{{ $order->created_at?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('orders.show', $order->order_number) }}" class="text-sky-400 hover:underline">Open</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
