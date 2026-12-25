@extends('layouts.admin')

@section('title', 'Settings — Admin')

@section('content')
    <h1 class="text-2xl font-bold">Store settings</h1>
    <p class="mt-1 text-sm text-muted">Values saved here override <code>.env</code> for payment, Polar, email, code update and license settings.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-danger/30 bg-danger/10 px-4 py-3 text-sm text-danger">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="mt-6 max-w-3xl rounded-xl border {{ count($pendingMigrations) ? 'border-warning/40 bg-warning/10' : 'border-line bg-surface' }} p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold">Database migrations</h2>
                @if (count($pendingMigrations))
                    <p class="mt-1 text-sm text-body">{{ count($pendingMigrations) }} migration(s) are waiting to run.</p>
                    <ul class="mt-2 list-inside list-disc font-mono text-xs text-muted">
                        @foreach ($pendingMigrations as $migration)
                            <li>{{ $migration }}</li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-1 text-sm text-muted">The database is up to date.</p>
                @endif
            </div>
            @if (count($pendingMigrations))
                <form method="POST" action="{{ route('admin.settings.migrate') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover" onclick="return confirm('Run the pending database migrations now? Make a database backup first.');">
                        Run pending migrations
                    </button>
                </form>
            @endif
        </div>
    </section>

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
            <div class="mt-4 max-w-xs">
                <label for="pending_order_cancel_days" class="mb-1 block text-sm text-body">Cancel unpaid pending orders after (days)</label>
                <input id="pending_order_cancel_days" name="pending_order_cancel_days" type="number" min="0" max="365" value="{{ old('pending_order_cancel_days', $current['pending_order_cancel_days']) }}"
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                <p class="mt-1 text-xs text-muted">Pending orders with no payment are cancelled after this many days. Use 0 to turn this off. The cleanup runs every hour with cron, and also when you open the admin dashboard or orders page.</p>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Polar</h2>
            <p class="mt-1 text-xs text-muted">Webhook URL: <span class="font-mono">{{ route('webhooks.polar') }}</span> (events: order.paid, order.refunded, refund.updated, subscription.updated, subscription.canceled, subscription.uncanceled, subscription.revoked). Use the same URL in both Polar environments. Only the active gateway is used for checkout. Webhooks from both environments are accepted.</p>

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
            <h2 class="font-semibold">Email notifications</h2>
            <p class="mt-1 text-xs text-muted">Paid orders, support tickets and replies use these mail settings. Saved values override <code>.env</code>. Use <strong>Log only</strong> for local tests and <strong>SMTP</strong> for real email.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="notification_email" class="mb-1 block text-sm text-body">Admin notification email</label>
                    <input id="notification_email" name="notification_email" type="email" maxlength="190" value="{{ old('notification_email', $current['notification_email']) }}" placeholder="support@freenetly.com"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                    <p class="mt-1 text-xs text-muted">New tickets and customer replies go to this address. Empty uses support@freenetly.com.</p>
                </div>
                <div>
                    <label for="mail_mailer" class="mb-1 block text-sm text-body">Mailer</label>
                    <select id="mail_mailer" name="mail_mailer" class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                        @foreach (['smtp' => 'SMTP (real email)', 'sendmail' => 'Sendmail', 'log' => 'Log only (no email sent)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('mail_mailer', $current['mail_mailer']) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h3 class="mt-5 text-sm font-semibold text-body-strong">SMTP server</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="mail_host" class="mb-1 block text-sm text-body">Host</label>
                    <input id="mail_host" name="mail_host" type="text" maxlength="255" value="{{ old('mail_host', $current['mail_host']) }}" placeholder="smtp.example.com"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="mail_port" class="mb-1 block text-sm text-body">Port</label>
                        <input id="mail_port" name="mail_port" type="number" min="1" max="65535" value="{{ old('mail_port', $current['mail_port']) }}" placeholder="587"
                               class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                    </div>
                    <div>
                        <label for="mail_scheme" class="mb-1 block text-sm text-body">Security</label>
                        <select id="mail_scheme" name="mail_scheme" class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                            @foreach (['' => 'Auto', 'smtp' => 'STARTTLS', 'smtps' => 'SSL'] as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('mail_scheme', $current['mail_scheme']) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="mail_username" class="mb-1 block text-sm text-body">User name</label>
                    <input id="mail_username" name="mail_username" type="text" maxlength="255" value="{{ old('mail_username', $current['mail_username']) }}" autocomplete="off"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
                <div>
                    <label for="mail_password" class="mb-1 block text-sm text-body">Password</label>
                    <input id="mail_password" name="mail_password" type="password" autocomplete="off"
                           placeholder="{{ $hasMailPassword ? 'Saved — leave blank to keep' : 'SMTP password' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasMailPassword)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_mail_password" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved password
                        </label>
                    @endif
                </div>
                <div>
                    <label for="mail_from_address" class="mb-1 block text-sm text-body">From address</label>
                    <input id="mail_from_address" name="mail_from_address" type="email" maxlength="190" value="{{ old('mail_from_address', $current['mail_from_address']) }}" placeholder="support@freenetly.com"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
                <div>
                    <label for="mail_from_name" class="mb-1 block text-sm text-body">From name</label>
                    <input id="mail_from_name" name="mail_from_name" type="text" maxlength="120" value="{{ old('mail_from_name', $current['mail_from_name']) }}" placeholder="FreeNetly"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-line bg-surface p-6">
            <h2 class="font-semibold">Code updates and deploy</h2>
            <p class="mt-1 text-xs text-muted">The updater on <code>/install.php</code> and the panel installer use the update token. Make a read-only token for both private code repositories (Contents: Read-only).</p>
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
                <div>
                    <label for="deploy_token" class="mb-1 block text-sm text-body">Deploy token</label>
                    <input id="deploy_token" name="deploy_token" type="password" autocomplete="off"
                           placeholder="{{ $hasDeployToken ? 'Saved — leave blank to keep' : 'Long secret value used by GitHub Actions' }}"
                           class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 font-mono text-xs focus:border-accent focus:outline-none">
                    @if ($hasDeployToken)
                        <label class="mt-1 flex items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="clear_deploy_token" value="1" class="rounded border-line-strong bg-surface-deep"> Remove saved token
                        </label>
                    @endif
                    <p class="mt-1 text-xs text-muted">The GitHub Actions workflow sends this token to <code>/deploy/run</code> to unpack <code>vendor.zip</code> and run migrations. Save the same value as the <code>DEPLOY_TOKEN</code> secret in GitHub.</p>
                </div>
            </div>
        </section>

        <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">
            Save settings
        </button>
    </form>

    <section class="mt-6 max-w-3xl rounded-xl border border-line bg-surface p-6">
        <h2 class="font-semibold">Test Polar connection</h2>
        <p class="mt-1 text-xs text-muted">Calls Polar with the token for the active payment gateway. This checks the token and shows if a webhook secret is saved.</p>
        <form method="POST" action="{{ route('admin.settings.test-polar') }}" class="mt-4">
            @csrf
            <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">Test Polar connection</button>
        </form>
    </section>

    <section class="mt-6 max-w-3xl rounded-xl border border-line bg-surface p-6">
        <h2 class="font-semibold">Send a test email</h2>
        <p class="mt-1 text-xs text-muted">Save the settings above first. Then send a test email to check your mail server.</p>
        <form method="POST" action="{{ route('admin.settings.test-email') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-[240px] flex-1">
                <label for="test_email" class="mb-1 block text-sm text-body">Send to</label>
                <input id="test_email" name="email" type="email" maxlength="190" value="{{ old('email', $testEmail) }}" required
                       class="w-full rounded-lg border border-line-strong bg-surface-deep px-3 py-2 focus:border-accent focus:outline-none">
            </div>
            <button type="submit" class="rounded-lg bg-accent-bg px-4 py-2.5 font-semibold text-on-accent hover:bg-accent-bg-hover">Send test email</button>
        </form>
    </section>
@endsection
