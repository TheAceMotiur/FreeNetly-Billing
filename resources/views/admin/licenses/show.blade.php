@extends('layouts.admin')

@section('title', 'License '.$license->license_key.' — Admin')

@section('content')
    <a href="{{ route('admin.licenses.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to licenses</a>
    <h1 class="mt-2 font-mono text-2xl font-bold">{{ $license->license_key }}</h1>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-6 lg:col-span-2">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-400">Customer</dt>
                    <dd class="font-medium">{{ $license->customer_email }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Plan</dt>
                    <dd class="font-medium">{{ $license->plan->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Status</dt>
                    <dd class="font-medium capitalize">{{ $license->isExpired() ? 'expired' : $license->status }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Expires</dt>
                    <dd class="font-medium">{{ $license->expires_at?->format('Y-m-d H:i') ?? 'Never (lifetime)' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Order</dt>
                    <dd class="font-medium">
                        <a href="{{ route('admin.orders.show', $license->order) }}" class="text-sky-400 hover:underline">{{ $license->order->order_number }}</a>
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-400">Server IPs</dt>
                    <dd class="font-medium">{{ $license->activations->count() }} / {{ $license->max_ips }} used</dd>
                </div>
            </dl>

            <h2 class="mt-8 text-base font-semibold">Activated server IPs</h2>
            @if ($license->activations->isEmpty())
                <p class="mt-2 text-sm text-slate-400">No server IP is activated.</p>
            @else
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach ($license->activations as $activation)
                        <li class="rounded-lg bg-slate-950 px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-mono text-base">{{ $activation->ip_address }}</p>
                                    <p class="text-xs text-slate-500">
                                        Activated {{ $activation->activated_at?->format('Y-m-d H:i') }}
                                        @if ($activation->domain) · {{ $activation->domain }} @endif
                                        @if ($activation->instance_id) · Instance {{ $activation->instance_id }} @endif
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('admin.licenses.activations.destroy', [$license, $activation->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-400 hover:underline">Remove</button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('admin.licenses.activations.ip', [$license, $activation->id]) }}" class="mt-3 flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="flex-1">
                                    <label for="new_ip_{{ $activation->id }}" class="mb-1 block text-xs text-slate-400">Change to a new IP</label>
                                    <input id="new_ip_{{ $activation->id }}" name="new_ip" type="text" placeholder="203.0.113.10" required
                                           class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 font-mono text-slate-100 focus:border-sky-500 focus:outline-none">
                                </div>
                                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-sm hover:bg-slate-700">Change IP</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="space-y-4">
            <form method="POST" action="{{ route('admin.licenses.extend', $license) }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                @csrf
                <h2 class="font-semibold">Extend license</h2>
                <p class="mt-1 text-xs text-slate-400">Adds time to the current expiry date.</p>
                <div class="mt-3 flex gap-2">
                    <button type="submit" name="billing_cycle" value="monthly" class="flex-1 rounded-lg bg-slate-800 px-3 py-2 text-sm hover:bg-slate-700">+1 month</button>
                    <button type="submit" name="billing_cycle" value="yearly" class="flex-1 rounded-lg bg-slate-800 px-3 py-2 text-sm hover:bg-slate-700">+1 year</button>
                </div>
            </form>

            @if ($license->status === 'revoked')
                <form method="POST" action="{{ route('admin.licenses.reactivate', $license) }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                    @csrf
                    <h2 class="font-semibold">Reactivate license</h2>
                    <p class="mt-1 text-xs text-slate-400">The license becomes active again if it is not expired.</p>
                    <button type="submit" class="mt-3 w-full rounded-lg bg-emerald-500 px-4 py-2 font-semibold text-slate-950 hover:bg-emerald-400">
                        Reactivate
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.licenses.revoke', $license) }}" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                    @csrf
                    <h2 class="font-semibold">Revoke license</h2>
                    <p class="mt-1 text-xs text-slate-400">The control panel will reject this key at the next check.</p>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-rose-700 px-4 py-2 text-sm text-rose-300 hover:bg-rose-950">
                        Revoke
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
