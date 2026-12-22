@extends('layouts.admin')

@section('title', 'Licenses — Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Licenses</h1>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.licenses.index') }}" class="flex gap-2">
                <input name="q" type="text" value="{{ $search }}" placeholder="Search key or email"
                       class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm focus:border-sky-500 focus:outline-none">
                <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 text-sm hover:bg-slate-700">Search</button>
            </form>
            <a href="{{ route('admin.licenses.create') }}" class="rounded-lg bg-sky-500 px-4 py-1.5 text-sm font-semibold text-slate-950 hover:bg-sky-400">
                Issue license
            </a>
        </div>
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-slate-400">
                <tr>
                    <th class="px-4 py-3">License key</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Expires</th>
                    <th class="px-4 py-3">IPs</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($licenses as $license)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $license->license_key }}</td>
                        <td class="px-4 py-3">{{ $license->customer_email }}</td>
                        <td class="px-4 py-3">{{ $license->plan->name }}</td>
                        <td class="px-4 py-3 capitalize">{{ $license->isExpired() ? 'expired' : $license->status }}</td>
                        <td class="px-4 py-3">{{ $license->expires_at?->format('Y-m-d') ?? 'Lifetime' }}</td>
                        <td class="px-4 py-3">{{ $license->activations_count }}/{{ $license->max_ips }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.licenses.show', $license) }}" class="text-sky-400 hover:underline">View</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">No licenses found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $licenses->links() }}</div>
@endsection
