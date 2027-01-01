<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseNotification extends Model
{
    protected $fillable = [
        'license_id',
        'type',
        'period_key',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    /**
     * Record that a notification was sent. Returns false when it was already sent
     * for the same license, type and period.
     */
    public static function claim(License $license, string $type, string $periodKey): bool
    {
        $row = static::firstOrCreate(
            [
                'license_id' => $license->id,
                'type' => $type,
                'period_key' => $periodKey,
            ],
            [
                'sent_at' => now(),
            ],
        );

        return $row->wasRecentlyCreated;
    }
}
