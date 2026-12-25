<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'order_id',
        'plan_id',
        'license_key',
        'customer_email',
        'status',
        'expires_at',
        'max_ips',
        'last_checked_at',
        'last_checked_ip',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'max_ips' => 'integer',
            'last_checked_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->status === 'active' && ! $this->isExpired();
    }

    public function billingCycle(): string
    {
        return $this->order?->billing_cycle ?? 'monthly';
    }

    /**
     * The cycle this license can switch to (monthly <-> yearly), or null when
     * a switch is not possible. Switching needs a paid Polar subscription and
     * a Polar product for both cycles.
     */
    public function switchCycleTarget(): ?string
    {
        $cycle = $this->billingCycle();

        if (! in_array($cycle, ['monthly', 'yearly'], true) || ! $this->isUsable()) {
            return null;
        }

        $order = $this->order;

        if (! $order || $order->status !== 'paid' || ! is_string($order->polar_subscription_id) || trim($order->polar_subscription_id) === '') {
            return null;
        }

        $plan = $this->plan;
        $target = $cycle === 'monthly' ? 'yearly' : 'monthly';

        if (! $plan || ! $plan->supportsCycle($target)) {
            return null;
        }

        if ($plan->polarProductFor($cycle) === null || $plan->polarProductFor($target) === null) {
            return null;
        }

        return $target;
    }
}
