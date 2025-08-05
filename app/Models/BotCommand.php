<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotCommand extends Model
{
    use HasFactory;

    protected $fillable = [
        'command',
        'handler_class',
        'description',
        'parameters',
        'is_active',
        'usage_count'
    ];

    protected $casts = [
        'parameters' => 'array',
        'is_active' => 'boolean',
        'usage_count' => 'integer'
    ];

    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getHandlerInstance()
    {
        if (!class_exists($this->handler_class)) {
            throw new \Exception("Handler class {$this->handler_class} not found");
        }

        return new $this->handler_class();
    }
}
