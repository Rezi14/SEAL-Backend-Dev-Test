<?php

namespace App\Domain\Repositories;

use App\Infrastructure\Persistence\Models\LeaveBalance;

interface LeaveBalanceRepositoryInterface
{
    public function findOrCreateForUserAndYear(int $userId, int $year, int $defaultQuota): LeaveBalance;

    public function findOrCreateForUpdate(int $userId, int $year, int $defaultQuota): LeaveBalance;

    public function incrementUsedDays(LeaveBalance $balance, int $days): LeaveBalance;
}
