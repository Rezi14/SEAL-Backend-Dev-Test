<?php

namespace App\Application\UseCases\Leave;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveBalance;

final readonly class GetLeaveBalanceUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private LeaveBalanceRepositoryInterface $leaveBalances,
    ) {}

    public function execute(int $userId, ?int $year = null): LeaveBalance
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            throw new ResourceNotFoundException('User', $userId);
        }

        $targetYear = $year ?? (int) now()->format('Y');

        return $this->leaveBalances->findOrCreateForUserAndYear(
            userId: $user->id,
            year: $targetYear,
            defaultQuota: (int) config('leave.annual_quota', 12),
        );
    }
}
