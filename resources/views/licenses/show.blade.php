@extends('layouts.app')

@section('title', 'License '.$license->license_key.' — FreeNetly')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('licenses.index') }}" class="text-sm text-muted hover:text-heading">← Look up another license</a>

        @if (session('status'))
            <div class="alert-success mt-4">
                <x-icon name="check-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="alert-error mt-4">
                <x-icon name="exclamation-triangle" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="mt-4 rounded-xl border border-line bg-surface p-6">
            <p class="text-sm text-muted">License key</p>
            <p class="mt-1 select-all font-mono text-2xl font-bold tracking-wider">{{ $license->license_key }}</p>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted">Plan</dt>
                    <dd class="font-medium">{{ $license->plan->name }} — {{ \App\Models\Plan::cycleLabel($license->order->billing_cycle) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Status</dt>
                    <dd class="font-medium capitalize">{{ $license->isExpired() ? 'expired' : $license->status }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Expires</dt>
                    <dd class="font-medium">{{ $license->expires_at?->format('Y-m-d') ?? 'Never (lifetime)' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Server IPs</dt>
                    <dd class="font-medium">{{ $license->activations->count() }} / {{ $license->max_ips }} used</dd>
                </div>
            </dl>

            @if ($license->order && $license->isUsable())
                @php
                    $targetCycle = $license->switchCycleTarget();
                    $targetPrice = $targetCycle ? $license->plan->priceFor($targetCycle) : null;
                @endphp
                @if ($targetCycle && $targetPrice !== null)
                    <div class="mt-8 rounded-lg border border-line bg-surface-deep p-4">
                        <h2 class="text-base font-semibold text-heading">Change billing cycle</h2>
                        <p class="mt-1 text-sm text-muted">
                            Switch from {{ \App\Models\Plan::cycleLabel($license->order->billing_cycle) }} to {{ \App\Models\Plan::cycleLabel($targetCycle) }}.
                            Polar applies the change now, charges or credits the prorated difference, and starts a new billing period.
                        </p>
                        <form method="POST" action="{{ route('licenses.switch-cycle') }}" class="mt-3">
                            @csrf
                            <input type="hidden" name="license_key" value="{{ $license->license_key }}">
                            <input type="hidden" name="customer_email" value="{{ $license->customer_email }}">
                            <input type="hidden" name="cycle" value="{{ $targetCycle }}">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <x-icon name="arrows-right-left" class="h-4 w-4" />
                                Switch to {{ \App\Models\Plan::cycleLabel($targetCycle) }} — ${{ number_format((float) $targetPrice, 2) }} per {{ $targetCycle === 'yearly' ? 'year' : 'month' }}
                            </button>
                        </form>
                    </div>
                @endif
            @endif

            <h2 class="mt-8 text-base font-semibold">Activated server IPs</h2>
            @if ($license->activations->isEmpty())
                <p class="mt-2 text-sm text-muted">No server IP is activated yet. Enter this key in your FreeNetly Web Control Panel to activate your server IP.</p>
            @else
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach ($license->activations as $activation)
                        <li class="rounded-lg bg-surface-deep px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-base">{{ $activation->ip_address }}</span>
                                <span class="text-xs text-faint">since {{ $activation->activated_at?->format('Y-m-d') }}</span>
                            </div>

                            @if ($license->isUsable())
                                <form method="POST" action="{{ route('licenses.change-ip') }}" class="mt-3 flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input type="hidden" name="license_key" value="{{ $license->license_key }}">
                                    <input type="hidden" name="customer_email" value="{{ $license->customer_email }}">
                                    <input type="hidden" name="old_ip" value="{{ $activation->ip_address }}">
                                    <div class="flex-1">
                                        <label for="new_ip_{{ $activation->id }}" class="mb-1 block text-xs text-muted">New server IP (for example after you move to a new server)</label>
                                        <input id="new_ip_{{ $activation->id }}" name="new_ip" type="text" placeholder="203.0.113.10" required
                                               class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 font-mono text-heading focus:border-accent focus:outline-none">
                                    </div>
                                    <button type="submit" class="rounded-lg bg-accent-bg px-3 py-1.5 text-sm font-semibold text-on-accent hover:bg-accent-bg-hover">
                                        Change IP
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-faint">Use Change IP when you move to a new server. The old IP stops working at the next license check.</p>
            @endif
        </div>
    </div>
@endsection
