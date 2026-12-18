<?php

namespace App\Application\UseCases\Leave;

use App\Application\DTOs\ReviewLeaveRequestDTO;
use App\Domain\Enums\LeaveStatus;
use App\Domain\Exceptions\InvalidLeaveStatusTransitionException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\Repositories\LeaveStatusLogRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveRequest;
use Illuminate\Support\Facades\DB;

final readonly class RejectLeaveRequestUseCase
{
    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRequests,
        private LeaveStatusLogRepositoryInterface $statusLogs,
    ) {}

    public function execute(ReviewLeaveRequestDTO $dto): LeaveRequest
    {
        return DB::transaction(function () use ($dto): LeaveRequest {
            $leaveRequest = $this->leaveRequests->findByIdForUpdate($dto->leaveRequestId);

            if ($leaveRequest === null) {
                throw new ResourceNotFoundException('Leave request', $dto->leaveRequestId);
            }

            if (! $leaveRequest->status->canTransitionTo(LeaveStatus::Rejected)) {
                throw new InvalidLeaveStatusTransitionException(
                    currentStatus: $leaveRequest->status->value,
                    targetStatus: LeaveStatus::Rejected->value,
                );
            }

            $previousStatus = $leaveRequest->status->value;

            $updated = $this->leaveRequests->update($leaveRequest, [
                'status' => LeaveStatus::Rejected,
                'reviewed_by' => $dto->adminId,
                'reviewed_at' => now(),
                'review_note' => $dto->reviewNote,
            ]);

            $this->statusLogs->record(
                leaveRequestId: $updated->id,
                fromStatus: $previousStatus,
                toStatus: LeaveStatus::Rejected->value,
                changedBy: $dto->adminId,
                note: $dto->reviewNote ?? 'Leave request rejected.',
            );

            return $updated->load(['user', 'reviewer', 'statusLogs.actor']);
        });
    }
}
