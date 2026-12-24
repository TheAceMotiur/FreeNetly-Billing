<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applySettingsFromDatabase();
    }

    /**
     * Admin -> Settings stores values in the settings table. Apply them on top
     * of config/billing.php so the admin panel controls billing without .env.
     */
    private function applySettingsFromDatabase(): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }

            $values = Setting::allValues();
        } catch (\Throwable) {
            return;
        }

        foreach (Setting::CONFIG_MAP as $key => $configPath) {
            if (isset($values[$key]) && trim((string) $values[$key]) !== '') {
                config([$configPath => $values[$key]]);
            }
        }

        // Older installs saved one Polar token and secret plus an environment.
        // Move those values to the matching sandbox or live slot.
        $legacySlots = [
            'polar_access_token' => 'access_token',
            'polar_webhook_secret' => 'webhook_secret',
        ];

        $legacyMode = ($values['polar_environment'] ?? '') === 'production' ? 'live' : 'sandbox';

        foreach ($legacySlots as $legacyKey => $slot) {
            $newKey = 'polar_'.$legacyMode.'_'.$slot;

            if (trim((string) ($values[$legacyKey] ?? '')) !== '' && trim((string) ($values[$newKey] ?? '')) === '') {
                config(['billing.polar.'.$legacyMode.'.'.$slot => $values[$legacyKey]]);
            }
        }

        // The old gateway value "polar" is now "polar_sandbox" or "polar_live".
        if ((string) config('billing.payment_gateway') === 'polar') {
            config(['billing.payment_gateway' => $legacyMode === 'live' ? 'polar_live' : 'polar_sandbox']);
        }
    }
}
