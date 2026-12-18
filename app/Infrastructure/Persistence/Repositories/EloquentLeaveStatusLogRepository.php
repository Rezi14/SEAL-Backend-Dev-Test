<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\LeaveStatusLogRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveStatusLog;

final class EloquentLeaveStatusLogRepository implements LeaveStatusLogRepositoryInterface
{
    public function record(
        int $leaveRequestId,
        ?string $fromStatus,
        string $toStatus,
        int $changedBy,
        ?string $note = null,
    ): LeaveStatusLog {
        return LeaveStatusLog::query()->create([
            'leave_request_id' => $leaveRequestId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $changedBy,
            'note' => $note,
            'created_at' => now(),
        ]);
    }
}
