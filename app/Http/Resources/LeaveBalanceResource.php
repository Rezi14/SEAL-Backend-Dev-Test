<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Models\LeaveBalance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LeaveBalance
 */
final class LeaveBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user_id,
            'year' => $this->year,
            'annual_quota' => $this->annual_quota,
            'used_days' => $this->used_days,
            'remaining_days' => $this->remaining_days,
        ];
    }
}
