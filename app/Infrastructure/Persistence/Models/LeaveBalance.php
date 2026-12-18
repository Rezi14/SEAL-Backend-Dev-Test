<?php

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $table = 'leave_balances';

    protected $fillable = [
        'user_id',
        'year',
        'annual_quota',
        'used_days',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'annual_quota' => 'integer',
            'used_days' => 'integer',
        ];
    }

    public function getRemainingDaysAttribute(): int
    {
        return max(0, $this->annual_quota - $this->used_days);
    }

    public function hasSufficientQuota(int $requestedDays): bool
    {
        return ($this->used_days + $requestedDays) <= $this->annual_quota;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
