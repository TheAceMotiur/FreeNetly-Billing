@extends('layouts.account')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Hello, {{ $user->name }}</h1>
            <p class="mt-1 text-sm text-slate-400">This is your dashboard for licenses and orders.</p>
        </div>
        <a href="{{ route('pricing') }}" class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">
            Buy a license
        </a>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Active licenses</p>
            <p class="mt-1 text-2xl font-bold text-emerald-300">{{ $stats['active_licenses'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">All licenses</p>
            <p class="mt-1 text-2xl font-bold">{{ $stats['licenses'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Orders</p>
            <p class="mt-1 text-2xl font-bold">{{ $stats['orders'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
            <p class="text-sm text-slate-400">Total paid</p>
            <p class="mt-1 text-2xl font-bold">${{ number_format((float) $stats['spent'], 2) }}</p>
        </div>
    </div>

    <section class="mt-10">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">My licenses</h2>
            <a href="{{ route('account.licenses') }}" class="text-sm text-sky-400 hover:underline">View all licenses →</a>
        </div>
        @if ($licenses->isEmpty())
            <div class="mt-3 rounded-xl border border-slate-800 bg-slate-900 p-5 text-sm text-slate-400">
                No license uses this email yet. <a href="{{ route('pricing') }}" class="text-sky-400 hover:underline">See plans</a>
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
            <h2 class="text-lg font-semibold">My orders</h2>
            <a href="{{ route('account.orders') }}" class="text-sm text-sky-400 hover:underline">View all orders →</a>
        </div>
        @if ($orders->isEmpty())
            <div class="mt-3 rounded-xl border border-slate-800 bg-slate-900 p-5 text-sm text-slate-400">
                No orders use this email yet. <a href="{{ route('pricing') }}" class="text-sky-400 hover:underline">See plans</a>
            </div>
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

    <section class="mt-10 rounded-xl border border-slate-800 bg-slate-900 p-5">
        <h2 class="text-lg font-semibold">Need help?</h2>
        <p class="mt-1 text-sm text-slate-400">Read the guides, or contact support with your order number.</p>
        <div class="mt-4 flex flex-wrap gap-3 text-sm">
            <a href="{{ route('docs.show', 'activation') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">Activation guide</a>
            <a href="{{ route('faq') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">FAQ</a>
            <a href="{{ route('contact') }}" class="rounded-lg border border-slate-700 px-4 py-2 hover:border-slate-500">Contact support</a>
        </div>
    </section>
@endsection
