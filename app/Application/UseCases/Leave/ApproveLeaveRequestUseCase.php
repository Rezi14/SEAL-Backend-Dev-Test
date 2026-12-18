<?php

namespace App\Application\UseCases\Leave;

use App\Application\DTOs\ReviewLeaveRequestDTO;
use App\Domain\Enums\LeaveStatus;
use App\Domain\Exceptions\InsufficientLeaveQuotaException;
use App\Domain\Exceptions\InvalidLeaveStatusTransitionException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\Repositories\LeaveStatusLogRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveRequest;
use Illuminate\Support\Facades\DB;

final readonly class ApproveLeaveRequestUseCase
{
    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRequests,
        private LeaveBalanceRepositoryInterface $leaveBalances,
        private LeaveStatusLogRepositoryInterface $statusLogs,
    ) {}

    public function execute(ReviewLeaveRequestDTO $dto): LeaveRequest
    {
        return DB::transaction(function () use ($dto): LeaveRequest {
            $leaveRequest = $this->leaveRequests->findByIdForUpdate($dto->leaveRequestId);

            if ($leaveRequest === null) {
                throw new ResourceNotFoundException('Leave request', $dto->leaveRequestId);
            }

            if (! $leaveRequest->status->canTransitionTo(LeaveStatus::Approved)) {
                throw new InvalidLeaveStatusTransitionException(
                    currentStatus: $leaveRequest->status->value,
                    targetStatus: LeaveStatus::Approved->value,
                );
            }

            $year = (int) $leaveRequest->start_date->format('Y');
            $balance = $this->leaveBalances->findOrCreateForUpdate(
                userId: $leaveRequest->user_id,
                year: $year,
                defaultQuota: (int) config('leave.annual_quota', 12),
            );

            if (! $balance->hasSufficientQuota($leaveRequest->total_days)) {
                throw new InsufficientLeaveQuotaException(
                    requestedDays: $leaveRequest->total_days,
                    remainingDays: $balance->remaining_days,
                    year: $year,
                );
            }

            $previousStatus = $leaveRequest->status->value;

            $this->leaveBalances->incrementUsedDays($balance, $leaveRequest->total_days);

            $updated = $this->leaveRequests->update($leaveRequest, [
                'status' => LeaveStatus::Approved,
                'reviewed_by' => $dto->adminId,
                'reviewed_at' => now(),
                'review_note' => $dto->reviewNote,
            ]);

            $this->statusLogs->record(
                leaveRequestId: $updated->id,
                fromStatus: $previousStatus,
                toStatus: LeaveStatus::Approved->value,
                changedBy: $dto->adminId,
                note: $dto->reviewNote ?? 'Leave request approved.',
            );

            return $updated->load(['user', 'reviewer', 'statusLogs.actor']);
        });
    }
}
