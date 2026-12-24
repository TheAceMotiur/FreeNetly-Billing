@extends('layouts.admin')

@section('title', 'New license — Admin')

@section('content')
    <a href="{{ route('admin.licenses.index') }}" class="text-sm text-muted hover:text-heading">← Back to licenses</a>
    <h1 class="mt-2 text-2xl font-bold">Issue a license</h1>
    <p class="mt-1 text-sm text-muted">Use this for a manual sale or a replacement key. The license is active at once.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.licenses.store') }}" class="mt-6 max-w-xl space-y-4 rounded-xl border border-line bg-surface p-6">
        @csrf

        <div>
            <label for="plan_id" class="mb-1 block text-sm text-body">Plan</label>
            <select id="plan_id" name="plan_id" required class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>{{ $plan->name }} (max {{ $plan->max_ips }} IPs)</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="customer_email" class="mb-1 block text-sm text-body">Customer email</label>
            <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" required
                   class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
        </div>

        <div>
            <label for="billing_cycle" class="mb-1 block text-sm text-body">Billing cycle</label>
            <select id="billing_cycle" name="billing_cycle" required class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                <option value="monthly" @selected(old('billing_cycle') === 'monthly')>Monthly (1 month)</option>
                <option value="yearly" @selected(old('billing_cycle') === 'yearly')>Yearly (1 year)</option>
                <option value="lifetime" @selected(old('billing_cycle') === 'lifetime')>Lifetime (no expiry)</option>
            </select>
        </div>

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Issue license
        </button>
    </form>
@endsection
