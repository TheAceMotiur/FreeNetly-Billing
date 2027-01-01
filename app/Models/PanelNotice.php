<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PanelNotice extends Model
{
    public const LEVELS = ['info', 'warning', 'critical'];

    protected $fillable = [
        'title',
        'body',
        'level',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function ($inner) use ($now) {
                $inner->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($inner) use ($now) {
                $inner->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * @return list<array{id: int, title: string, body: string, level: string}>
     */
    public static function activePayload(): array
    {
        return static::active()
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (PanelNotice $notice) => [
                'id' => $notice->id,
                'title' => $notice->title,
                'body' => $notice->body,
                'level' => in_array($notice->level, self::LEVELS, true) ? $notice->level : 'info',
            ])
            ->values()
            ->all();
    }
}
