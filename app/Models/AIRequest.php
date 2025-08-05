<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AIRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'conversation_id',
        'service_type',
        'request_type',
        'input_data',
        'output_data',
        'status',
        'error_message',
        'tokens_used',
        'cost',
        'processed_at'
    ];

    protected $casts = [
        'input_data' => 'array',
        'output_data' => 'array',
        'tokens_used' => 'integer',
        'cost' => 'decimal:6',
        'processed_at' => 'datetime'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function getProcessingTimeAttribute(): ?int
    {
        if (!$this->processed_at || !$this->created_at) {
            return null;
        }

        return $this->created_at->diffInSeconds($this->processed_at);
    }

    public function scopeByService($query, string $service)
    {
        return $query->where('service_type', $service);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('request_type', $type);
    }

    public function scopeSuccessful($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
