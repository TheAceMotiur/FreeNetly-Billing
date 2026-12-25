<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Services\PolarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    public function edit(): View
    {
        $values = Setting::allValues();

        return view('admin.settings.edit', [
            'values' => $values,
            'current' => [
                'payment_gateway' => $values['payment_gateway'] ?? config('billing.payment_gateway'),
                'currency' => $values['currency'] ?? config('billing.currency'),
                'license_prefix' => $values['license_prefix'] ?? config('billing.license_prefix'),
                'pending_order_cancel_days' => $values['pending_order_cancel_days'] ?? 7,
                'polar_sandbox_access_token' => $values['polar_sandbox_access_token'] ?? config('billing.polar.sandbox.access_token'),
                'polar_sandbox_webhook_secret' => $values['polar_sandbox_webhook_secret'] ?? config('billing.polar.sandbox.webhook_secret'),
                'polar_live_access_token' => $values['polar_live_access_token'] ?? config('billing.polar.live.access_token'),
                'polar_live_webhook_secret' => $values['polar_live_webhook_secret'] ?? config('billing.polar.live.webhook_secret'),
                'update_token' => $values['update_token'] ?? config('billing.update_token'),
                'deploy_token' => $values['deploy_token'] ?? config('billing.deploy_token'),
                'notification_email' => $values['notification_email'] ?? config('billing.notification_email'),
                'mail_mailer' => $values['mail_mailer'] ?? config('mail.default'),
                'mail_host' => $values['mail_host'] ?? config('mail.mailers.smtp.host'),
                'mail_port' => $values['mail_port'] ?? config('mail.mailers.smtp.port'),
                'mail_scheme' => $values['mail_scheme'] ?? config('mail.mailers.smtp.scheme'),
                'mail_username' => $values['mail_username'] ?? config('mail.mailers.smtp.username'),
                'mail_from_address' => $values['mail_from_address'] ?? config('mail.from.address'),
                'mail_from_name' => $values['mail_from_name'] ?? config('mail.from.name'),
            ],
            'hasPolarSandboxToken' => trim((string) config('billing.polar.sandbox.access_token')) !== '',
            'hasPolarSandboxWebhook' => trim((string) config('billing.polar.sandbox.webhook_secret')) !== '',
            'hasPolarLiveToken' => trim((string) config('billing.polar.live.access_token')) !== '',
            'hasPolarLiveWebhook' => trim((string) config('billing.polar.live.webhook_secret')) !== '',
            'hasUpdateToken' => trim((string) config('billing.update_token')) !== '',
            'hasDeployToken' => trim((string) config('billing.deploy_token')) !== '',
            'hasMailPassword' => trim((string) config('mail.mailers.smtp.password')) !== '',
            'testEmail' => (string) ($values['notification_email'] ?? config('billing.notification_email') ?? config('mail.from.address')),
            'pendingMigrations' => $this->pendingMigrations(),
        ]);
    }

    public function runMigrations(): RedirectResponse
    {
        try {
            $exit = Artisan::call('migrate', ['--force' => true]);
            $output = trim(Artisan::output());

            if ($exit !== 0) {
                return back()->with('error', 'Migration failed: '.$output);
            }
        } catch (Throwable $e) {
            return back()->with('error', 'Migration failed: '.$e->getMessage());
        }

        return redirect()->route('admin.settings.edit')->with('status', 'Database migrations are done. '.($output !== '' ? $output : ''));
    }

    public function testPolar(PolarService $polar): RedirectResponse
    {
        try {
            $info = $polar->testConnection();
        } catch (Throwable $e) {
            return back()->with('error', 'Polar connection failed: '.$e->getMessage());
        }

        return back()->with('status', 'Polar '.$info['mode'].' token works. Webhook secret: '.($info['webhook_secret'] ? 'saved' : 'not set').'. Products found in the first page: '.$info['products'].'.');
    }

    /**
     * @return array<int, string>
     */
    private function pendingMigrations(): array
    {
        try {
            $migrator = app('migrator');
            $files = array_keys($migrator->getMigrationFiles(database_path('migrations')));
            $ran = $migrator->getRepository()->getRan();

            return array_values(array_diff($files, $ran));
        } catch (Throwable) {
            return [];
        }
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_gateway' => ['required', 'in:polar_sandbox,polar_live'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'license_prefix' => ['required', 'string', 'min:2', 'max:8', 'alpha_num'],
            'pending_order_cancel_days' => ['nullable', 'integer', 'between:0,365'],
            'polar_sandbox_access_token' => ['nullable', 'string', 'max:500'],
            'polar_sandbox_webhook_secret' => ['nullable', 'string', 'max:500'],
            'polar_live_access_token' => ['nullable', 'string', 'max:500'],
            'polar_live_webhook_secret' => ['nullable', 'string', 'max:500'],
            'update_token' => ['nullable', 'string', 'max:500'],
            'deploy_token' => ['nullable', 'string', 'max:500'],
            'clear_polar_sandbox_access_token' => ['nullable', 'boolean'],
            'clear_polar_sandbox_webhook_secret' => ['nullable', 'boolean'],
            'clear_polar_live_access_token' => ['nullable', 'boolean'],
            'clear_polar_live_webhook_secret' => ['nullable', 'boolean'],
            'clear_update_token' => ['nullable', 'boolean'],
            'clear_deploy_token' => ['nullable', 'boolean'],
            'notification_email' => ['nullable', 'email', 'max:190'],
            'mail_mailer' => ['nullable', 'in:smtp,sendmail,log'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_scheme' => ['nullable', 'in:smtp,smtps'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'mail_from_address' => ['nullable', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:120'],
            'clear_mail_password' => ['nullable', 'boolean'],
        ]);

        Setting::setValue('payment_gateway', $data['payment_gateway']);
        Setting::setValue('currency', strtoupper($data['currency']));
        Setting::setValue('license_prefix', strtoupper($data['license_prefix']));

        // Ordinary fields are only changed when the form sends them.
        $optional = [
            'pending_order_cancel_days', 'notification_email', 'mail_mailer', 'mail_host', 'mail_port',
            'mail_scheme', 'mail_username', 'mail_from_address', 'mail_from_name',
        ];

        foreach ($optional as $key) {
            if ($request->exists($key)) {
                $value = $data[$key] ?? null;
                Setting::setValue($key, $value === null ? '' : trim((string) $value));
            }
        }

        // Secrets: an empty field keeps the saved value. The "clear" box removes it.
        $this->updateSecret('polar_sandbox_access_token', $data['polar_sandbox_access_token'] ?? null, $request->boolean('clear_polar_sandbox_access_token'));
        $this->updateSecret('polar_sandbox_webhook_secret', $data['polar_sandbox_webhook_secret'] ?? null, $request->boolean('clear_polar_sandbox_webhook_secret'));
        $this->updateSecret('polar_live_access_token', $data['polar_live_access_token'] ?? null, $request->boolean('clear_polar_live_access_token'));
        $this->updateSecret('polar_live_webhook_secret', $data['polar_live_webhook_secret'] ?? null, $request->boolean('clear_polar_live_webhook_secret'));
        $this->updateSecret('update_token', $data['update_token'] ?? null, $request->boolean('clear_update_token'));
        $this->updateSecret('deploy_token', $data['deploy_token'] ?? null, $request->boolean('clear_deploy_token'));
        $this->updateSecret('mail_password', $data['mail_password'] ?? null, $request->boolean('clear_mail_password'));

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
    }

    public function sendTestEmail(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        try {
            $notifications->sendTestEmail($data['email']);
        } catch (\Throwable $e) {
            return back()->with('error', 'The test email failed: '.$e->getMessage());
        }

        return back()->with('status', 'Test email sent to '.$data['email'].'.');
    }

    private function updateSecret(string $key, ?string $value, bool $clear): void
    {
        if ($clear) {
            Setting::setValue($key, '');

            return;
        }

        if ($value !== null && trim($value) !== '') {
            Setting::setValue($key, trim($value));
        }
    }
}
