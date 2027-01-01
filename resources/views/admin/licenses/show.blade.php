@extends('layouts.admin')

@section('title', 'License '.$license->license_key.' — Admin')

@section('content')
    <a href="{{ route('admin.licenses.index') }}" class="text-sm text-muted hover:text-heading">← Back to licenses</a>
    <h1 class="mt-2 font-mono text-2xl font-bold">{{ $license->license_key }}</h1>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="rounded-xl border border-line bg-surface p-6 lg:col-span-2">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted">Customer</dt>
                    <dd class="font-medium">{{ $license->customer_email }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Plan</dt>
                    <dd class="font-medium">{{ $license->plan->name }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Status</dt>
                    <dd class="font-medium capitalize">{{ $license->isExpired() ? 'expired' : $license->status }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Expires</dt>
                    <dd class="font-medium">{{ $license->expires_at?->format('Y-m-d H:i') ?? 'Never (lifetime)' }}</dd>
                </div>
                <div>
                    <dt class="text-muted">Order</dt>
                    <dd class="font-medium">
                        <a href="{{ route('admin.orders.show', $license->order) }}" class="text-accent hover:underline">{{ $license->order->order_number }}</a>
                    </dd>
                </div>
                <div>
                    <dt class="text-muted">Server IPs</dt>
                    <dd class="font-medium">{{ $license->activations->count() }} / {{ $license->max_ips }} used</dd>
                </div>
                <div>
                    <dt class="text-muted">Last checked</dt>
                    <dd class="font-medium">{{ $license->last_checked_at?->format('Y-m-d H:i') ?? 'Not checked yet' }}@if ($license->last_checked_ip) · {{ $license->last_checked_ip }}@endif</dd>
                </div>
            </dl>

            <h2 class="mt-8 text-base font-semibold">Activated server IPs</h2>
            @if ($license->activations->isEmpty())
                <p class="mt-2 text-sm text-muted">No server IP is activated.</p>
            @else
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach ($license->activations as $activation)
                        <li class="rounded-lg bg-surface-deep px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-mono text-base">{{ $activation->ip_address }}</p>
                                    <p class="text-xs text-faint">
                                        Activated {{ $activation->activated_at?->format('Y-m-d H:i') }}
                                        @if ($activation->domain) · {{ $activation->domain }} @endif
                                        @if ($activation->instance_id) · Instance {{ $activation->instance_id }} @endif
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('admin.licenses.activations.destroy', [$license, $activation->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-danger hover:underline">Remove</button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('admin.licenses.activations.ip', [$license, $activation->id]) }}" class="mt-3 flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="flex-1">
                                    <label for="new_ip_{{ $activation->id }}" class="mb-1 block text-xs text-muted">Change to a new IP</label>
                                    <input id="new_ip_{{ $activation->id }}" name="new_ip" type="text" placeholder="203.0.113.10" required
                                           class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 font-mono text-heading focus:border-accent focus:outline-none">
                                </div>
                                <button type="submit" class="rounded-lg bg-chip px-3 py-1.5 text-sm hover:bg-line">Change IP</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 class="mt-8 text-base font-semibold">Recent license activity</h2>
            @if (($events ?? collect())->isEmpty())
                <p class="mt-2 text-sm text-muted">No activation activity is recorded yet.</p>
            @else
                <div class="mt-3 overflow-x-auto rounded-lg border border-line">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface-deep text-xs uppercase text-muted">
                        <tr>
                            <th class="px-3 py-2">When</th>
                            <th class="px-3 py-2">Event</th>
                            <th class="px-3 py-2">IP</th>
                            <th class="px-3 py-2">Instance</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($events as $event)
                            <tr class="border-t border-line">
                                <td class="whitespace-nowrap px-3 py-2 text-xs text-muted">{{ $event->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="px-3 py-2">{{ str_replace('_', ' ', $event->event) }}</td>
                                <td class="px-3 py-2 font-mono text-xs">{{ $event->ip_address ?: '—' }}</td>
                                <td class="break-all px-3 py-2 font-mono text-[11px] text-muted">{{ $event->instance_id ?: '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            <form method="POST" action="{{ route('admin.licenses.extend', $license) }}" class="rounded-xl border border-line bg-surface p-5">
                @csrf
                <h2 class="font-semibold">Extend license</h2>
                <p class="mt-1 text-xs text-muted">Adds time to the current expiry date.</p>
                <div class="mt-3 flex gap-2">
                    <button type="submit" name="billing_cycle" value="monthly" class="flex-1 rounded-lg bg-chip px-3 py-2 text-sm hover:bg-line">+1 month</button>
                    <button type="submit" name="billing_cycle" value="yearly" class="flex-1 rounded-lg bg-chip px-3 py-2 text-sm hover:bg-line">+1 year</button>
                </div>
            </form>

            @if ($license->status === 'revoked')
                <form method="POST" action="{{ route('admin.licenses.reactivate', $license) }}" class="rounded-xl border border-line bg-surface p-5">
                    @csrf
                    <h2 class="font-semibold">Reactivate license</h2>
                    <p class="mt-1 text-xs text-muted">The license becomes active again if it is not expired.</p>
                    <button type="submit" class="mt-3 w-full rounded-lg bg-success px-4 py-2 font-semibold text-on-accent hover:bg-success-strong">
                        Reactivate
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.licenses.revoke', $license) }}" class="rounded-xl border border-line bg-surface p-5">
                    @csrf
                    <h2 class="font-semibold">Revoke license</h2>
                    <p class="mt-1 text-xs text-muted">The control panel will reject this key at the next check.</p>
                    <button type="submit" class="mt-3 w-full rounded-lg border border-danger/30 px-4 py-2 text-sm text-danger hover:bg-danger/10">
                        Revoke
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
