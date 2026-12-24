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
        'polar_access_token' => 'billing.polar.access_token',
        'polar_webhook_secret' => 'billing.polar.webhook_secret',
        'polar_environment' => 'billing.polar.environment',
        'bank_name' => 'billing.bank_details.bank_name',
        'bank_account_name' => 'billing.bank_details.account_name',
        'bank_account_number' => 'billing.bank_details.account_number',
        'bank_instructions' => 'billing.bank_details.instructions',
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
