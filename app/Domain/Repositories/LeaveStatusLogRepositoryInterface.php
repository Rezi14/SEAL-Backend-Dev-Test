<?php

namespace App\Domain\Repositories;

use App\Infrastructure\Persistence\Models\LeaveStatusLog;

interface LeaveStatusLogRepositoryInterface
{
    public function record(
        int $leaveRequestId,
        ?string $fromStatus,
        string $toStatus,
        int $changedBy,
        ?string $note = null,
    ): LeaveStatusLog;
}
