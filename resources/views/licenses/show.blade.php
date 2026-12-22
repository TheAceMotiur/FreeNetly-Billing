@extends('layouts.app')

@section('title', 'License '.$license->license_key.' — FreeNetly Billing')

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('licenses.index') }}" class="text-sm text-slate-400 hover:text-white">← Look up another license</a>

        <div class="mt-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
            <p class="text-sm text-slate-400">License key</p>
            <p class="mt-1 select-all font-mono text-2xl font-bold tracking-wider">{{ $license->license_key }}</p>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-slate-400">Plan</dt>
                    <dd class="font-medium">{{ $license->plan->name }} — {{ \App\Models\Plan::cycleLabel($license->order->billing_cycle) }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Status</dt>
                    <dd class="font-medium capitalize">{{ $license->isExpired() ? 'expired' : $license->status }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Expires</dt>
                    <dd class="font-medium">{{ $license->expires_at?->format('Y-m-d') ?? 'Never (lifetime)' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Server IPs</dt>
                    <dd class="font-medium">{{ $license->activations->count() }} / {{ $license->max_ips }} used</dd>
                </div>
            </dl>

            <h2 class="mt-8 text-base font-semibold">Activated server IPs</h2>
            @if ($license->activations->isEmpty())
                <p class="mt-2 text-sm text-slate-400">No server IP is activated yet. Enter this key in your FreeNetly Web Control Panel to activate your server IP.</p>
            @else
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach ($license->activations as $activation)
                        <li class="rounded-lg bg-slate-950 px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-base">{{ $activation->ip_address }}</span>
                                <span class="text-xs text-slate-500">since {{ $activation->activated_at?->format('Y-m-d') }}</span>
                            </div>

                            @if ($license->isUsable())
                                <form method="POST" action="{{ route('licenses.change-ip') }}" class="mt-3 flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input type="hidden" name="license_key" value="{{ $license->license_key }}">
                                    <input type="hidden" name="customer_email" value="{{ $license->customer_email }}">
                                    <input type="hidden" name="old_ip" value="{{ $activation->ip_address }}">
                                    <div class="flex-1">
                                        <label for="new_ip_{{ $activation->id }}" class="mb-1 block text-xs text-slate-400">New server IP (for example after you move to a new server)</label>
                                        <input id="new_ip_{{ $activation->id }}" name="new_ip" type="text" placeholder="203.0.113.10" required
                                               class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 font-mono text-slate-100 focus:border-sky-500 focus:outline-none">
                                    </div>
                                    <button type="submit" class="rounded-lg bg-sky-500 px-3 py-1.5 text-sm font-semibold text-slate-950 hover:bg-sky-400">
                                        Change IP
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-slate-500">Use Change IP when you move to a new server. The old IP stops working at the next license check.</p>
            @endif
        </div>
    </div>
@endsection
