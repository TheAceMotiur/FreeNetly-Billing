@extends('layouts.admin')

@section('title', 'Plans — Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold">Plans</h1>
        <a href="{{ route('admin.plans.create') }}" class="rounded-lg bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">
            New plan
        </a>
    </div>

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-slate-400">
                <tr>
                    <th class="px-4 py-3">Plan</th>
                    <th class="px-4 py-3">Monthly</th>
                    <th class="px-4 py-3">Yearly</th>
                    <th class="px-4 py-3">Lifetime</th>
                    <th class="px-4 py-3">Max IPs</th>
                    <th class="px-4 py-3">Pro features</th>
                    <th class="px-4 py-3">Polar products</th>
                    <th class="px-4 py-3">Active</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($plans as $plan)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $plan->name }}</td>
                        <td class="px-4 py-3">${{ number_format((float) $plan->price_monthly, 2) }}</td>
                        <td class="px-4 py-3">${{ number_format((float) $plan->price_yearly, 2) }}</td>
                        <td class="px-4 py-3">{{ $plan->price_lifetime !== null ? '$'.number_format((float) $plan->price_lifetime, 2) : '—' }}</td>
                        <td class="px-4 py-3">{{ $plan->max_ips }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            {{ implode(', ', array_filter([$plan->allows_api ? 'API' : null, $plan->allows_reseller ? 'Reseller' : null])) ?: '—' }}
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-400">
                            @php
                                $ids = array_filter([
                                    'M' => $plan->polar_product_monthly,
                                    'Y' => $plan->polar_product_yearly,
                                    'L' => $plan->polar_product_lifetime,
                                ]);
                            @endphp
                            {{ $ids ? implode(', ', array_map(fn ($k, $v) => $k.': '.$v, array_keys($ids), $ids)) : 'Not set' }}
                        </td>
                        <td class="px-4 py-3">{{ $plan->is_active ? 'Yes' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.plans.edit', $plan) }}" class="text-sky-400 hover:underline">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-6 text-center text-slate-400">No plans yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
