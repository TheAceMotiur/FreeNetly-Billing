@php
    $p = $plan;
    $val = fn (string $field, $default = null) => old($field, $p?->{$field} ?? $default);
@endphp

<div>
    <label for="name" class="mb-1 block text-sm text-slate-300">Name</label>
    <input id="name" name="name" type="text" value="{{ $val('name') }}" required
           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
</div>

<div>
    <label for="description" class="mb-1 block text-sm text-slate-300">Description</label>
    <input id="description" name="description" type="text" value="{{ $val('description') }}"
           class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <div>
        <label for="price_monthly" class="mb-1 block text-sm text-slate-300">Monthly price</label>
        <input id="price_monthly" name="price_monthly" type="number" step="0.01" min="0" value="{{ $val('price_monthly', 0) }}" required
               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
    </div>
    <div>
        <label for="price_yearly" class="mb-1 block text-sm text-slate-300">Yearly price</label>
        <input id="price_yearly" name="price_yearly" type="number" step="0.01" min="0" value="{{ $val('price_yearly', 0) }}" required
               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
    </div>
    <div>
        <label for="price_lifetime" class="mb-1 block text-sm text-slate-300">Lifetime price (optional)</label>
        <input id="price_lifetime" name="price_lifetime" type="number" step="0.01" min="0" value="{{ $val('price_lifetime') }}"
               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="max_ips" class="mb-1 block text-sm text-slate-300">Max server IPs</label>
        <input id="max_ips" name="max_ips" type="number" min="1" value="{{ $val('max_ips', 1) }}" required
               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
    </div>
    <div>
        <label for="sort_order" class="mb-1 block text-sm text-slate-300">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ $val('sort_order', 0) }}"
               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
    </div>
</div>

<fieldset class="space-y-3 rounded-lg border border-slate-800 bg-slate-950 p-4">
    <legend class="px-1 text-sm font-semibold text-slate-200">Pro features</legend>
    <label class="flex items-center gap-2 text-sm text-slate-300">
        <input type="checkbox" name="allows_api" value="1" @checked(old('allows_api', $p?->allows_api ?? false)) class="rounded border-slate-600 bg-slate-950">
        API access (API tokens and the panel API)
    </label>
    <label class="flex items-center gap-2 text-sm text-slate-300">
        <input type="checkbox" name="allows_reseller" value="1" @checked(old('allows_reseller', $p?->allows_reseller ?? false)) class="rounded border-slate-600 bg-slate-950">
        Reseller system (users can sell hosting)
    </label>
</fieldset>

<div>
    <label for="features" class="mb-1 block text-sm text-slate-300">Features (one per line)</label>
    <textarea id="features" name="features" rows="5"
              class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">{{ $val('features', implode("\n", $p?->features ?? [])) }}</textarea>
</div>

<fieldset class="space-y-3 rounded-lg border border-slate-800 bg-slate-950 p-4">
    <legend class="px-1 text-sm font-semibold text-slate-200">Polar product IDs</legend>
    <p class="text-xs text-slate-400">Create one Polar product for each billing cycle you sell, then paste its product ID here. The price on Polar must match the price above.</p>
    <div class="grid gap-3 sm:grid-cols-3">
        <div>
            <label for="polar_product_monthly" class="mb-1 block text-sm text-slate-300">Monthly product ID</label>
            <input id="polar_product_monthly" name="polar_product_monthly" type="text" value="{{ $val('polar_product_monthly') }}" placeholder="uuid"
                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 font-mono text-xs focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label for="polar_product_yearly" class="mb-1 block text-sm text-slate-300">Yearly product ID</label>
            <input id="polar_product_yearly" name="polar_product_yearly" type="text" value="{{ $val('polar_product_yearly') }}" placeholder="uuid"
                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 font-mono text-xs focus:border-sky-500 focus:outline-none">
        </div>
        <div>
            <label for="polar_product_lifetime" class="mb-1 block text-sm text-slate-300">Lifetime product ID</label>
            <input id="polar_product_lifetime" name="polar_product_lifetime" type="text" value="{{ $val('polar_product_lifetime') }}" placeholder="uuid"
                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 font-mono text-xs focus:border-sky-500 focus:outline-none">
        </div>
    </div>
</fieldset>

<label class="flex items-center gap-2 text-sm text-slate-300">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $p?->is_active ?? true)) class="rounded border-slate-600 bg-slate-950">
    Active (shown on the pricing page)
</label>
