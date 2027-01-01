@extends('layouts.admin')

@section('title', 'Installed servers — Admin')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="eyebrow"><x-icon name="server" class="h-3.5 w-3.5" /> Fleet</p>
            <h1 class="mt-2 text-2xl font-bold text-heading">Installed servers</h1>
            <p class="mt-1 text-sm text-muted">Each panel check-in shows here: version, IP, last contact and the license it uses.</p>
        </div>
        <form method="GET" action="{{ route('admin.fleet.index') }}" class="flex flex-wrap items-center gap-2">
            <input name="q" value="{{ $q }}" placeholder="License, email, domain or IP" class="rounded-lg border border-line-strong bg-surface-deep px-3 py-2 text-sm focus:border-accent focus:outline-none">
            <label class="inline-flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="filter" value="stale" @checked($stale)> Stale only
            </label>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        </form>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Servers</p>
            <p class="mt-1 text-2xl font-bold text-heading">{{ $stats['total'] }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Seen in 24 hours</p>
            <p class="mt-1 text-2xl font-bold text-heading">{{ $stats['online'] }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">Stale</p>
            <p class="mt-1 text-2xl font-bold text-heading">{{ $stats['stale'] }}</p>
            <p class="mt-1 text-xs text-muted">Versions: {{ $stats['versions'] !== [] ? implode(', ', $stats['versions']) : 'none yet' }}</p>
        </div>
    </div>

    @if ($activations->isEmpty())
        <div class="card mt-6 p-6 text-sm text-muted">No server checked in yet.</div>
    @else
        <div class="table-wrap mt-6">
            <table class="w-full text-left text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-4 py-3">License</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Server</th>
                        <th class="px-4 py-3">Panel version</th>
                        <th class="px-4 py-3">Last contact</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($activations as $activation)
                        @php($license = $activation->license)
                        @php($isStale = $activation->last_seen_at === null || $activation->last_seen_at->lt(now()->subDay()))
                        <tr>
                            <td class="px-4 py-3">
                                @if ($license)
                                    <a href="{{ route('admin.licenses.show', $license) }}" class="link font-mono text-xs">{{ $license->license_key }}</a>
                                    <div class="mt-0.5 text-xs text-muted">{{ $license->plan?->name }} · {{ ucfirst($license->status) }}</div>
                                @else
                                    <span class="text-muted">Removed license</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-body">{{ $license?->customer_email ?? '—' }}</td>
                            <td class="px-4 py-3 text-body">
                                <div class="font-medium">{{ $activation->domain ?: '—' }}</div>
                                <div class="font-mono text-xs text-muted">{{ $activation->ip_address }}</div>
                                @if ($activation->instance_id)
                                    <div class="mt-0.5 break-all font-mono text-[11px] text-faint">{{ $activation->instance_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-body">{{ $activation->panel_version ?: 'unknown' }}</td>
                            <td class="px-4 py-3">
                                @if ($isStale)
                                    <span class="badge border-warning/30 bg-warning/10 text-warning">{{ $activation->last_seen_at?->diffForHumans() ?? 'never' }}</span>
                                @else
                                    <span class="text-body">{{ $activation->last_seen_at?->diffForHumans() }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $activations->links() }}</div>
    @endif
@endsection
