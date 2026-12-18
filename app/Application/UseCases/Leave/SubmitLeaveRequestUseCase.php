<?php

namespace App\Application\UseCases\Leave;

use App\Application\DTOs\SubmitLeaveRequestDTO;
use App\Domain\Enums\LeaveStatus;
use App\Domain\Exceptions\CrossYearLeaveRequestException;
use App\Domain\Exceptions\InsufficientLeaveQuotaException;
use App\Domain\Exceptions\NoWorkingDaysException;
use App\Domain\Exceptions\OverlappingLeaveRequestException;
use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\Repositories\LeaveStatusLogRepositoryInterface;
use App\Domain\Services\WorkingDaysCalculator;
use App\Domain\Storage\FileStorageInterface;
use App\Infrastructure\Persistence\Models\LeaveRequest;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class SubmitLeaveRequestUseCase
{
    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRequests,
        private LeaveBalanceRepositoryInterface $leaveBalances,
        private LeaveStatusLogRepositoryInterface $statusLogs,
        private WorkingDaysCalculator $workingDaysCalculator,
        private FileStorageInterface $fileStorage,
    ) {}

    public function execute(SubmitLeaveRequestDTO $dto): LeaveRequest
    {
        $startDate = new DateTimeImmutable($dto->startDate);
        $endDate = new DateTimeImmutable($dto->endDate);

        $startYear = (int) $startDate->format('Y');
        $endYear = (int) $endDate->format('Y');

        if ($startYear !== $endYear) {
            throw new CrossYearLeaveRequestException($startYear, $endYear);
        }

        $totalDays = $this->workingDaysCalculator->count($startDate, $endDate);

        if ($totalDays === 0) {
            throw new NoWorkingDaysException($dto->startDate, $dto->endDate);
        }

        if ($this->leaveRequests->hasOverlappingRequest($dto->userId, $dto->startDate, $dto->endDate)) {
            throw new OverlappingLeaveRequestException($dto->startDate, $dto->endDate);
        }

        $balance = $this->leaveBalances->findOrCreateForUserAndYear(
            userId: $dto->userId,
            year: $startYear,
            defaultQuota: (int) config('leave.annual_quota', 12),
        );

        if (! $balance->hasSufficientQuota($totalDays)) {
            throw new InsufficientLeaveQuotaException(
                requestedDays: $totalDays,
                remainingDays: $balance->remaining_days,
                year: $startYear,
            );
        }

        $storedPath = $this->fileStorage->store(
            $dto->attachment,
            (string) config('leave.attachment_directory', 'leave-attachments'),
        );

        try {
            return DB::transaction(function () use ($dto, $totalDays, $storedPath): LeaveRequest {
                $leaveRequest = $this->leaveRequests->create([
                    'user_id' => $dto->userId,
                    'start_date' => $dto->startDate,
                    'end_date' => $dto->endDate,
                    'total_days' => $totalDays,
                    'reason' => $dto->reason,
                    'attachment_path' => $storedPath,
                    'attachment_original_name' => $dto->attachment->getClientOriginalName(),
                    'attachment_mime_type' => $dto->attachment->getClientMimeType() ?: 'application/octet-stream',
                    'status' => LeaveStatus::Pending,
                ]);

                $this->statusLogs->record(
                    leaveRequestId: $leaveRequest->id,
                    fromStatus: null,
                    toStatus: LeaveStatus::Pending->value,
                    changedBy: $dto->userId,
                    note: 'Leave request submitted.',
                );

                return $leaveRequest->load(['user', 'statusLogs.actor']);
            });
        } catch (Throwable $exception) {
            $this->fileStorage->delete($storedPath);

            throw $exception;
        }
    }
}
