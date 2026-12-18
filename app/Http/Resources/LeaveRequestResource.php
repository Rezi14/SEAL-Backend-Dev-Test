<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LeaveRequest
 */
final class LeaveRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'employee' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'start_date' => $this->start_date->format('Y-m-d'),
            'end_date' => $this->end_date->format('Y-m-d'),
            'total_days' => $this->total_days,
            'reason' => $this->reason,
            'status' => $this->status->value,
            'attachment' => [
                'original_name' => $this->attachment_original_name,
                'mime_type' => $this->attachment_mime_type,
                'download_url' => url("/api/v1/leave-requests/{$this->id}/attachment"),
            ],
            'review' => [
                'reviewed_by' => $this->whenLoaded('reviewer', fn (): ?array => $this->reviewer ? [
                    'id' => $this->reviewer->id,
                    'name' => $this->reviewer->name,
                    'email' => $this->reviewer->email,
                ] : null),
                'reviewed_at' => $this->reviewed_at?->toIso8601String(),
                'review_note' => $this->review_note,
            ],
            'status_logs' => LeaveStatusLogResource::collection($this->whenLoaded('statusLogs')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
