<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumThread extends Model
{
    protected $fillable = [
        'user_id',
        'category',
        'title',
        'body',
        'is_pinned',
        'is_locked',
        'views',
        'last_reply_at',
    ];

    public const CATEGORIES = [
        'general' => 'General discussion',
        'install' => 'Installation and servers',
        'license' => 'Licenses and API',
        'billing' => 'Billing and payments',
        'feature' => 'Feature requests',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
            'views' => 'integer',
            'last_reply_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ForumReply::class, 'thread_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function isLocked(): bool
    {
        return (bool) $this->is_locked;
    }

    public function isPinned(): bool
    {
        return (bool) $this->is_pinned;
    }
}
