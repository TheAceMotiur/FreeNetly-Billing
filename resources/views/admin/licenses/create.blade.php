@extends('layouts.admin')

@section('title', 'New license — Admin')

@section('content')
    <a href="{{ route('admin.licenses.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to licenses</a>
    <h1 class="mt-2 text-2xl font-bold">Issue a license</h1>
    <p class="mt-1 text-sm text-slate-400">Use this for a manual sale or a replacement key. The license is active at once.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-700 bg-rose-950 px-4 py-3 text-sm text-rose-200">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.licenses.store') }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-slate-800 bg-slate-900 p-6">
        @csrf

        <div>
            <label for="plan_id" class="mb-1 block text-sm text-slate-300">Plan</label>
            <select id="plan_id" name="plan_id" required class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>{{ $plan->name }} (max {{ $plan->max_ips }} IPs)</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="customer_email" class="mb-1 block text-sm text-slate-300">Customer email</label>
            <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" required
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
        </div>

        <div>
            <label for="billing_cycle" class="mb-1 block text-sm text-slate-300">Billing cycle</label>
            <select id="billing_cycle" name="billing_cycle" required class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 focus:border-sky-500 focus:outline-none">
                <option value="monthly" @selected(old('billing_cycle') === 'monthly')>Monthly (1 month)</option>
                <option value="yearly" @selected(old('billing_cycle') === 'yearly')>Yearly (1 year)</option>
                <option value="lifetime" @selected(old('billing_cycle') === 'lifetime')>Lifetime (no expiry)</option>
            </select>
        </div>

        <button type="submit" class="rounded-lg bg-sky-500 px-4 py-2.5 font-semibold text-slate-950 hover:bg-sky-400">
            Issue license
        </button>
    </form>
@endsection
