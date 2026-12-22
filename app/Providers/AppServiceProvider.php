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

        config(['billing.polar.api_url' => config('billing.polar.environment') === 'production'
            ? 'https://api.polar.sh/v1'
            : 'https://sandbox-api.polar.sh/v1']);
    }
}
