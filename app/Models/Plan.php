<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    public const CYCLES = ['monthly', 'yearly', 'lifetime'];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_monthly',
        'price_yearly',
        'price_lifetime',
        'max_ips',
        'allows_api',
        'allows_reseller',
        'features',
        'is_active',
        'sort_order',
        'polar_product_monthly',
        'polar_product_yearly',
        'polar_product_lifetime',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'price_lifetime' => 'decimal:2',
            'max_ips' => 'integer',
            'allows_api' => 'boolean',
            'allows_reseller' => 'boolean',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Public description. Old resale wording is shown with the current
     * reseller system text until the database copy is updated.
     */
    public function displayDescription(): string
    {
        $text = (string) $this->description;

        if (preg_match('/reseller|sell hosting|hosting business/i', $text)) {
            return 'For larger server setups. Includes API access, reseller system and priority support.';
        }

        return $text;
    }

    /**
     * Public feature list. Old resale wording is shown as "Reseller system"
     * until the database copy is updated.
     */
    public function displayFeatures(): array
    {
        return collect($this->features ?? [])
            ->map(fn ($line) => preg_match('/reseller|sell hosting/i', (string) $line) ? 'Reseller system' : trim((string) $line))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function priceFor(string $cycle): ?string
    {
        return match ($cycle) {
            'monthly' => $this->price_monthly,
            'yearly' => $this->price_yearly,
            'lifetime' => $this->price_lifetime,
            default => null,
        };
    }

    public function polarProductFor(string $cycle): ?string
    {
        $id = match ($cycle) {
            'monthly' => $this->polar_product_monthly,
            'yearly' => $this->polar_product_yearly,
            'lifetime' => $this->polar_product_lifetime,
            default => null,
        };

        return $id !== null && trim($id) !== '' ? trim($id) : null;
    }

    /**
     * Find the billing cycle that uses this Polar product ID.
     */
    public function cycleForPolarProduct(string $productId): ?string
    {
        $productId = trim($productId);

        if ($productId === '') {
            return null;
        }

        foreach (self::CYCLES as $cycle) {
            if ($this->polarProductFor($cycle) === $productId) {
                return $cycle;
            }
        }

        return null;
    }

    public function supportsCycle(string $cycle): bool
    {
        return in_array($cycle, self::CYCLES, true) && $this->priceFor($cycle) !== null;
    }

    public static function cycleLabel(string $cycle): string
    {
        return match ($cycle) {
            'monthly' => 'Monthly',
            'yearly' => 'Yearly',
            'lifetime' => 'Lifetime',
            default => ucfirst($cycle),
        };
    }
}
