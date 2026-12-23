<div class="rounded-xl border border-slate-800 bg-slate-900 p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="select-all font-mono text-lg font-bold tracking-wider">{{ $license->license_key }}</p>
        @php
            $status = $license->isExpired() ? 'expired' : $license->status;
            $statusClass = match ($status) {
                'active' => 'bg-emerald-950 text-emerald-200 border-emerald-700',
                'expired' => 'bg-amber-950 text-amber-200 border-amber-700',
                default => 'bg-slate-800 text-slate-300 border-slate-700',
            };
        @endphp
        <span class="rounded-full border px-2.5 py-1 text-xs font-semibold capitalize {{ $statusClass }}">{{ $status }}</span>
    </div>
    <p class="mt-2 text-sm text-slate-400">
        {{ $license->plan->name }} — {{ \App\Models\Plan::cycleLabel($license->order->billing_cycle) }}.
        Expires: {{ $license->expires_at?->format('Y-m-d') ?? 'Never' }}.
        Server IPs: {{ $license->activations->count() }} / {{ $license->max_ips }}.
    </p>
    <div class="mt-3 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('licenses.view', ['license_key' => $license->license_key, 'customer_email' => $license->customer_email]) }}"
           class="text-sky-400 hover:underline">Open license and server IPs</a>
        <a href="{{ route('docs.show', 'activation') }}" class="text-slate-400 hover:text-slate-200">Activation guide</a>
    </div>
</div>
