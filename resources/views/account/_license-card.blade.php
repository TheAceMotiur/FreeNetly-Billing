<div class="card card-hover p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="flex items-center gap-2.5 select-all font-mono text-lg font-bold tracking-wider text-white">
            <span class="icon-tile h-8 w-8 rounded-lg"><x-icon name="key" class="h-4 w-4" /></span>
            {{ $license->license_key }}
        </p>
        @php
            $status = $license->isExpired() ? 'expired' : $license->status;
            $statusClass = match ($status) {
                'active' => 'border-emerald-500/30 bg-emerald-500/10 text-emerald-300',
                'expired' => 'border-amber-500/30 bg-amber-500/10 text-amber-300',
                default => 'border-slate-600 bg-slate-800 text-slate-300',
            };
        @endphp
        <span class="badge capitalize {{ $statusClass }}">
            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
            {{ $status }}
        </span>
    </div>
    <div class="mt-4 grid gap-3 text-sm text-slate-400 sm:grid-cols-3">
        <p class="flex items-center gap-2"><x-icon name="tag" class="h-4 w-4 text-sky-400" /> {{ $license->plan->name }} — {{ \App\Models\Plan::cycleLabel($license->order->billing_cycle) }}</p>
        <p class="flex items-center gap-2"><x-icon name="clock" class="h-4 w-4 text-sky-400" /> Expires: {{ $license->expires_at?->format('Y-m-d') ?? 'Never' }}</p>
        <p class="flex items-center gap-2"><x-icon name="server-stack" class="h-4 w-4 text-sky-400" /> Server IPs: {{ $license->activations->count() }} / {{ $license->max_ips }}</p>
    </div>
    <div class="mt-4 flex flex-wrap gap-3 border-t border-white/[0.06] pt-4 text-sm">
        <a href="{{ route('licenses.view', ['license_key' => $license->license_key, 'customer_email' => $license->customer_email]) }}"
           class="btn btn-primary btn-sm"><x-icon name="arrows-right-left" class="h-4 w-4" /> Open license and server IPs</a>
        <a href="{{ route('docs.show', 'activation') }}" class="btn btn-secondary btn-sm"><x-icon name="book-open" class="h-4 w-4" /> Activation guide</a>
    </div>
</div>
