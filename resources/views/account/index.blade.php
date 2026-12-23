@extends('layouts.app')

@section('title', 'My account — FreeNetly Billing')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">My account</h1>
            <p class="mt-1 text-sm text-slate-400">{{ $user->name }} — {{ $user->email }}</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500">
                Log out
            </button>
        </form>
    </div>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">My licenses</h2>
        @if ($licenses->isEmpty())
            <p class="mt-2 text-sm text-slate-400">
                No license uses this email yet. <a href="{{ route('pricing') }}" class="text-sky-400 hover:underline">See plans</a>
            </p>
        @else
            <div class="mt-4 grid gap-4">
                @foreach ($licenses as $license)
                    <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="select-all font-mono text-lg font-bold tracking-wider">{{ $license->license_key }}</p>
                            <span class="rounded-full bg-slate-800 px-2.5 py-1 text-xs font-semibold capitalize text-slate-200">
                                {{ $license->isExpired() ? 'expired' : $license->status }}
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-slate-400">
                            {{ $license->plan->name }} — {{ \App\Models\Plan::cycleLabel($license->order->billing_cycle) }}.
                            Expires: {{ $license->expires_at?->format('Y-m-d') ?? 'Never' }}.
                            Server IPs: {{ $license->activations->count() }} / {{ $license->max_ips }}.
                        </p>
                        <a href="{{ route('licenses.view', ['license_key' => $license->license_key, 'customer_email' => $license->customer_email]) }}"
                           class="mt-3 inline-block text-sm text-sky-400 hover:underline">Open license and server IPs</a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-10">
        <h2 class="text-lg font-semibold">My orders</h2>
        @if ($orders->isEmpty())
            <p class="mt-2 text-sm text-slate-400">No orders use this email yet.</p>
        @else
            <div class="mt-4 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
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
        @endif
    </section>
@endsection
