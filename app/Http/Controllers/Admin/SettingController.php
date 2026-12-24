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
                'polar_access_token' => $values['polar_access_token'] ?? config('billing.polar.access_token'),
                'polar_webhook_secret' => $values['polar_webhook_secret'] ?? config('billing.polar.webhook_secret'),
                'polar_environment' => $values['polar_environment'] ?? config('billing.polar.environment'),
                'bank_name' => $values['bank_name'] ?? config('billing.bank_details.bank_name'),
                'bank_account_name' => $values['bank_account_name'] ?? config('billing.bank_details.account_name'),
                'bank_account_number' => $values['bank_account_number'] ?? config('billing.bank_details.account_number'),
                'bank_instructions' => $values['bank_instructions'] ?? config('billing.bank_details.instructions'),
                'update_token' => $values['update_token'] ?? config('billing.update_token'),
            ],
            'hasPolarToken' => trim((string) config('billing.polar.access_token')) !== '',
            'hasPolarWebhook' => trim((string) config('billing.polar.webhook_secret')) !== '',
            'hasUpdateToken' => trim((string) config('billing.update_token')) !== '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_gateway' => ['required', 'in:polar,manual,demo'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'license_prefix' => ['required', 'string', 'min:2', 'max:8', 'alpha_num'],
            'polar_environment' => ['required', 'in:sandbox,production'],
            'polar_access_token' => ['nullable', 'string', 'max:500'],
            'polar_webhook_secret' => ['nullable', 'string', 'max:500'],
            'bank_name' => ['nullable', 'string', 'max:190'],
            'bank_account_name' => ['nullable', 'string', 'max:190'],
            'bank_account_number' => ['nullable', 'string', 'max:190'],
            'bank_instructions' => ['nullable', 'string', 'max:500'],
            'update_token' => ['nullable', 'string', 'max:500'],
            'clear_polar_access_token' => ['nullable', 'boolean'],
            'clear_polar_webhook_secret' => ['nullable', 'boolean'],
            'clear_update_token' => ['nullable', 'boolean'],
        ]);

        Setting::setValue('payment_gateway', $data['payment_gateway']);
        Setting::setValue('currency', strtoupper($data['currency']));
        Setting::setValue('license_prefix', strtoupper($data['license_prefix']));
        Setting::setValue('polar_environment', $data['polar_environment']);

        foreach (['bank_name', 'bank_account_name', 'bank_account_number', 'bank_instructions'] as $field) {
            Setting::setValue($field, (string) ($data[$field] ?? ''));
        }

        // Secrets: an empty field keeps the saved value. The "clear" box removes it.
        $this->updateSecret('polar_access_token', $data['polar_access_token'] ?? null, $request->boolean('clear_polar_access_token'));
        $this->updateSecret('polar_webhook_secret', $data['polar_webhook_secret'] ?? null, $request->boolean('clear_polar_webhook_secret'));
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
