<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Models\LeaveStatusLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LeaveStatusLog
 */
final class LeaveStatusLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'note' => $this->note,
            'changed_by' => $this->whenLoaded('actor', fn (): array => [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'role' => $this->actor->role->value,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
