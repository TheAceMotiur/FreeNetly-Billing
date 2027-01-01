<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SupportBundle extends Model
{
    protected $fillable = [
        'code',
        'payload',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where(function ($inner) {
            $inner->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public static function findUsable(string $code): ?self
    {
        return static::query()
            ->where('code', strtoupper(trim($code)))
            ->usable()
            ->first();
    }
}
