@extends('layouts.admin')

@section('title', 'Settings — Admin')

@section('content')
    <h1 class="text-2xl font-bold">Billing settings</h1>
    <p class="mt-1 text-sm text-muted">Values saved here override <code>.env</code> for payment, Polar, code update and license settings.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-6 max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">General</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="payment_gateway" class="mb-1 block text-sm text-body">Payment gateway</label>
                    <select id="payment_gateway" name="payment_gateway" class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                        @foreach (['polar' => 'Polar (polar.sh)', 'manual' => 'Manual / bank transfer', 'demo' => 'Demo (test only)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_gateway', $current['payment_gateway']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="currency" class="mb-1 block text-sm text-body">Currency (3 letters)</label>
                    <input id="currency" name="currency" type="text" maxlength="3" value="{{ old('currency', $current['currency']) }}" required
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 uppercase focus:border-accent focus:outline-none">
                </div>
                <div>
                    <label for="license_prefix" class="mb-1 block text-sm text-body">License key prefix</label>
                    <input id="license_prefix" name="license_prefix" type="text" maxlength="8" value="{{ old('license_prefix', $current['license_prefix']) }}" required
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 uppercase focus:border-accent focus:outline-none">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Polar</h2>
            <p class="mt-1 text-xs text-muted">Webhook URL: <span class="font-mono">{{ route('webhooks.polar') }}</span> (events: order.paid, subscription.revoked).</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="polar_environment" class="mb-1 block text-sm text-body">Environment</label>
                    <select id="polar_environment" name="polar_environment" class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                        <option value="sandbox" @selected(old('polar_environment', $current['polar_environment']) === 'sandbox')>Sandbox (testing)</option>
                        <option value="production" @selected(old('polar_environment', $current['polar_environment']) === 'production')>Production (real payments)</option>
                    </select>
                </div>
                <div>
                    <label for="polar_access_token" class="mb-1 block text-sm text-body">Access token</label>
                    <input id="polar_access_token" name="polar_access_token" type="password" autocomplete="off"
                           placeholder="{{ $hasPolarToken ? 'Saved — leave blank to keep' : 'polar_oat_...' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasPolarToken)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_polar_access_token" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved token
                        </label>
                    @endif
                </div>
                <div class="sm:col-span-2">
                    <label for="polar_webhook_secret" class="mb-1 block text-sm text-body">Webhook secret</label>
                    <input id="polar_webhook_secret" name="polar_webhook_secret" type="password" autocomplete="off"
                           placeholder="{{ $hasPolarWebhook ? 'Saved — leave blank to keep' : 'whsec_...' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasPolarWebhook)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_polar_webhook_secret" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved secret
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Code updates</h2>
            <p class="mt-1 text-xs text-muted">The updater on <code>/install.php</code> uses this token to check and download code updates. Make a read-only token for the private code repository (Contents: Read-only).</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="update_token" class="mb-1 block text-sm text-body">Update token</label>
                    <input id="update_token" name="update_token" type="password" autocomplete="off"
                           placeholder="{{ $hasUpdateToken ? 'Saved — leave blank to keep' : 'github_pat_...' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasUpdateToken)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_update_token" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved token
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Bank transfer details (manual gateway)</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="bank_name" class="mb-1 block text-sm text-body">Bank name</label>
                    <input id="bank_name" name="bank_name" type="text" value="{{ old('bank_name', $current['bank_name']) }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
                <div>
                    <label for="bank_account_name" class="mb-1 block text-sm text-body">Account name</label>
                    <input id="bank_account_name" name="bank_account_name" type="text" value="{{ old('bank_account_name', $current['bank_account_name']) }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
                <div>
                    <label for="bank_account_number" class="mb-1 block text-sm text-body">Account number</label>
                    <input id="bank_account_number" name="bank_account_number" type="text" value="{{ old('bank_account_number', $current['bank_account_number']) }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
                <div>
                    <label for="bank_instructions" class="mb-1 block text-sm text-body">Instructions</label>
                    <input id="bank_instructions" name="bank_instructions" type="text" value="{{ old('bank_instructions', $current['bank_instructions']) }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
            </div>
        </section>

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Save settings
        </button>
    </form>
@endsection
