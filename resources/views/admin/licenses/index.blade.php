@extends('layouts.admin')

@section('title', 'Licenses — Admin')

@section('content')
    @php
        $query = array_filter([
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'status' => $filters['status'],
            'plan_id' => $filters['plan_id'],
        ], fn ($value) => $value !== null && $value !== '');
        $statuses = [null => 'All', 'active' => 'Active', 'expired' => 'Expired', 'revoked' => 'Revoked', 'pending' => 'Pending'];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Licenses</h1>
            <p class="mt-1 text-sm text-muted">{{ $summary['count'] }} {{ \Illuminate\Support\Str::plural('license', $summary['count']) }} · {{ $summary['usable'] }} usable now</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('admin.licenses.create') }}" class="rounded-lg bg-accent-bg px-4 py-1.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
                Issue license
            </a>
            <form method="POST" action="{{ route('admin.licenses.sync-subscriptions') }}" class="inline">
                @csrf
                <button type="submit" class="rounded-lg border border-line-strong px-3 py-1.5 font-medium text-body hover:border-accent hover:text-heading" onclick="return confirm('Read every active subscription from Polar and update license end dates?');">
                    Refresh from Polar
                </button>
            </form>
            <a href="{{ route('admin.licenses.export', $query) }}" class="rounded-lg border border-line-strong px-3 py-1.5 font-medium text-body hover:border-accent hover:text-heading">
                Export CSV
            </a>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap gap-2 text-sm">
        @foreach ($statuses as $key => $label)
            <a href="{{ route('admin.licenses.index', array_filter(['status' => $key] + $query)) }}"
               class="rounded-lg px-3 py-1.5 {{ $filters['status'] === $key ? 'bg-chip text-heading' : 'text-muted hover:text-heading' }}">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.licenses.index') }}" class="mt-3 flex flex-wrap items-end gap-3 rounded-xl border border-line bg-surface p-4 text-sm">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="min-w-52 flex-1">
            <label for="q" class="mb-1 block text-xs text-muted">Search</label>
            <input id="q" name="q" type="text" value="{{ $filters['q'] }}" placeholder="Search key or email"
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>
        <div>
            <label for="plan_id" class="mb-1 block text-xs text-muted">Plan</label>
            <select id="plan_id" name="plan_id" class="rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                <option value="">All plans</option>
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected($filters['plan_id'] === $plan->id)>{{ $plan->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2 font-semibold text-on-accent hover:bg-accent-bg-hover">Apply</button>
        @if ($query)
            <a href="{{ route('admin.licenses.index') }}" class="px-2 py-2 text-muted hover:text-heading">Clear</a>
        @endif
    </form>

    <div class="mt-6 overflow-x-auto rounded-xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3">License key</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Expires</th>
                    <th class="px-4 py-3">Last checked</th>
                    <th class="px-4 py-3">IPs</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($licenses as $license)
                    @php
                        $status = $license->isExpired() && $license->status === 'active' ? 'expired' : $license->status;
                        $statusClass = match ($status) {
                            'active' => 'border-success/30 bg-success/10 text-success',
                            'expired' => 'border-warning/30 bg-warning/10 text-warning',
                            'revoked' => 'border-danger/30 bg-danger/10 text-danger',
                            default => 'border-line-strong bg-chip text-body',
                        };
                    @endphp
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $license->license_key }}</td>
                        <td class="px-4 py-3">{{ $license->customer_email }}</td>
                        <td class="px-4 py-3">{{ $license->plan->name }}</td>
                        <td class="px-4 py-3"><span class="badge capitalize {{ $statusClass }}">{{ $status }}</span></td>
                        <td class="px-4 py-3">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
                        <td class="px-4 py-3 text-xs text-muted">{{ $license->last_checked_at?->diffForHumans() ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $license->activations_count }}/{{ $license->max_ips }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.licenses.show', $license) }}" class="text-accent hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-muted">No licenses found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $licenses->links() }}</div>
@endsection
