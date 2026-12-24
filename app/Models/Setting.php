<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Setting key => config path. Admin -> Settings changes these values.
     */
    public const CONFIG_MAP = [
        'payment_gateway' => 'billing.payment_gateway',
        'currency' => 'billing.currency',
        'license_prefix' => 'billing.license_prefix',
        'polar_sandbox_access_token' => 'billing.polar.sandbox.access_token',
        'polar_sandbox_webhook_secret' => 'billing.polar.sandbox.webhook_secret',
        'polar_live_access_token' => 'billing.polar.live.access_token',
        'polar_live_webhook_secret' => 'billing.polar.live.webhook_secret',
        'update_token' => 'billing.update_token',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @return array<string, string>
     */
    public static function allValues(): array
    {
        return static::query()->pluck('value', 'key')->all();
    }
}
