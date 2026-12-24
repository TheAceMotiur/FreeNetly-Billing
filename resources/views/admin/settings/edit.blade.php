@extends('layouts.admin')

@section('title', 'Settings — Admin')

@section('content')
    <h1 class="text-2xl font-bold">Store settings</h1>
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
                        @foreach (['polar_sandbox' => 'Polar Sandbox (test payments)', 'polar_live' => 'Polar Live (real payments)'] as $value => $label)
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
            <p class="mt-1 text-xs text-muted">Webhook URL: <span class="font-mono">{{ route('webhooks.polar') }}</span> (events: order.paid, subscription.revoked). Use the same URL in both Polar environments. Only the active gateway is used for checkout. Webhooks from both environments are accepted.</p>

            <h3 class="mt-5 text-sm font-semibold text-body-strong">Sandbox (test payments)</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="polar_sandbox_access_token" class="mb-1 block text-sm text-body">Access token</label>
                    <input id="polar_sandbox_access_token" name="polar_sandbox_access_token" type="password" autocomplete="off"
                           placeholder="{{ $hasPolarSandboxToken ? 'Saved — leave blank to keep' : 'polar_oat_... (sandbox)' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasPolarSandboxToken)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_polar_sandbox_access_token" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved token
                        </label>
                    @endif
                </div>
                <div>
                    <label for="polar_sandbox_webhook_secret" class="mb-1 block text-sm text-body">Webhook secret</label>
                    <input id="polar_sandbox_webhook_secret" name="polar_sandbox_webhook_secret" type="password" autocomplete="off"
                           placeholder="{{ $hasPolarSandboxWebhook ? 'Saved — leave blank to keep' : 'whsec_... (sandbox)' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasPolarSandboxWebhook)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_polar_sandbox_webhook_secret" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved secret
                        </label>
                    @endif
                </div>
            </div>

            <h3 class="mt-5 text-sm font-semibold text-body-strong">Live (real payments)</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="polar_live_access_token" class="mb-1 block text-sm text-body">Access token</label>
                    <input id="polar_live_access_token" name="polar_live_access_token" type="password" autocomplete="off"
                           placeholder="{{ $hasPolarLiveToken ? 'Saved — leave blank to keep' : 'polar_oat_... (live)' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasPolarLiveToken)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_polar_live_access_token" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved token
                        </label>
                    @endif
                </div>
                <div>
                    <label for="polar_live_webhook_secret" class="mb-1 block text-sm text-body">Webhook secret</label>
                    <input id="polar_live_webhook_secret" name="polar_live_webhook_secret" type="password" autocomplete="off"
                           placeholder="{{ $hasPolarLiveWebhook ? 'Saved — leave blank to keep' : 'whsec_... (live)' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasPolarLiveWebhook)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_polar_live_webhook_secret" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved secret
                        </label>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Code updates</h2>
            <p class="mt-1 text-xs text-muted">The updater on <code>/install.php</code> and the panel installer use this token. Make a read-only token for both private code repositories (Contents: Read-only).</p>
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

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Save settings
        </button>
    </form>
@endsection
