<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
                'polar_sandbox_access_token' => $values['polar_sandbox_access_token'] ?? config('billing.polar.sandbox.access_token'),
                'polar_sandbox_webhook_secret' => $values['polar_sandbox_webhook_secret'] ?? config('billing.polar.sandbox.webhook_secret'),
                'polar_live_access_token' => $values['polar_live_access_token'] ?? config('billing.polar.live.access_token'),
                'polar_live_webhook_secret' => $values['polar_live_webhook_secret'] ?? config('billing.polar.live.webhook_secret'),
                'update_token' => $values['update_token'] ?? config('billing.update_token'),
            ],
            'hasPolarSandboxToken' => trim((string) config('billing.polar.sandbox.access_token')) !== '',
            'hasPolarSandboxWebhook' => trim((string) config('billing.polar.sandbox.webhook_secret')) !== '',
            'hasPolarLiveToken' => trim((string) config('billing.polar.live.access_token')) !== '',
            'hasPolarLiveWebhook' => trim((string) config('billing.polar.live.webhook_secret')) !== '',
            'hasUpdateToken' => trim((string) config('billing.update_token')) !== '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_gateway' => ['required', 'in:polar_sandbox,polar_live'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'license_prefix' => ['required', 'string', 'min:2', 'max:8', 'alpha_num'],
            'polar_sandbox_access_token' => ['nullable', 'string', 'max:500'],
            'polar_sandbox_webhook_secret' => ['nullable', 'string', 'max:500'],
            'polar_live_access_token' => ['nullable', 'string', 'max:500'],
            'polar_live_webhook_secret' => ['nullable', 'string', 'max:500'],
            'update_token' => ['nullable', 'string', 'max:500'],
            'clear_polar_sandbox_access_token' => ['nullable', 'boolean'],
            'clear_polar_sandbox_webhook_secret' => ['nullable', 'boolean'],
            'clear_polar_live_access_token' => ['nullable', 'boolean'],
            'clear_polar_live_webhook_secret' => ['nullable', 'boolean'],
            'clear_update_token' => ['nullable', 'boolean'],
        ]);

        Setting::setValue('payment_gateway', $data['payment_gateway']);
        Setting::setValue('currency', strtoupper($data['currency']));
        Setting::setValue('license_prefix', strtoupper($data['license_prefix']));

        // Secrets: an empty field keeps the saved value. The "clear" box removes it.
        $this->updateSecret('polar_sandbox_access_token', $data['polar_sandbox_access_token'] ?? null, $request->boolean('clear_polar_sandbox_access_token'));
        $this->updateSecret('polar_sandbox_webhook_secret', $data['polar_sandbox_webhook_secret'] ?? null, $request->boolean('clear_polar_sandbox_webhook_secret'));
        $this->updateSecret('polar_live_access_token', $data['polar_live_access_token'] ?? null, $request->boolean('clear_polar_live_access_token'));
        $this->updateSecret('polar_live_webhook_secret', $data['polar_live_webhook_secret'] ?? null, $request->boolean('clear_polar_live_webhook_secret'));
        $this->updateSecret('update_token', $data['update_token'] ?? null, $request->boolean('clear_update_token'));

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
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
