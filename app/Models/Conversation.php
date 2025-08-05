<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'type',
        'context',
        'last_activity'
    ];

    protected $casts = [
        'context' => 'array',
        'last_activity' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiRequests(): HasMany
    {
        return $this->hasMany(AIRequest::class);
    }

    public function addContext(string $key, mixed $value): void
    {
        $context = $this->context ?? [];
        $context[$key] = $value;

        $this->update(['context' => $context]);
    }

    public function getContext(string $key, mixed $default = null): mixed
    {
        return data_get($this->context, $key, $default);
    }

    public function isActive(): bool
    {
        return $this->last_activity->gt(now()->subHours(24));
    }

    public function scopeActive($query)
    {
        return $query->where('last_activity', '>', now()->subHours(24));
    }
}
