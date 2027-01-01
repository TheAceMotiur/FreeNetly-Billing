<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseActivation extends Model
{
    protected $fillable = [
        'license_id',
        'domain',
        'instance_id',
        'instance_secret',
        'ip_address',
        'panel_version',
        'panel_info',
        'activated_at',
        'last_seen_at',
    ];

    protected $hidden = [
        'instance_secret',
    ];

    protected function casts(): array
    {
        return [
            'panel_info' => 'array',
            'activated_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
