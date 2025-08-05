<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Model
{
    use HasFactory;

    protected $fillable = [
        'telegram_id',
        'username',
        'first_name',
        'last_name',
        'language_code',
        'is_active',
        'settings'
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean'
    ];

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function aiRequests(): HasMany
    {
        return $this->hasMany(AIRequest::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->username ?: 'کاربر';
    }

    public function getPreferredAIServiceAttribute(): string
    {
        return $this->settings['preferred_ai_service'] ?? config('ai-services.default_service');
    }

    public function updateSettings(array $newSettings): void
    {
        $this->update([
            'settings' => array_merge($this->settings ?? [], $newSettings)
        ]);
    }
}
