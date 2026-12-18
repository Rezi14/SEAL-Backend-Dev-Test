<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\LeaveBalanceRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveBalance;

final class EloquentLeaveBalanceRepository implements LeaveBalanceRepositoryInterface
{
    public function findOrCreateForUserAndYear(int $userId, int $year, int $defaultQuota): LeaveBalance
    {
        return LeaveBalance::query()->firstOrCreate(
            ['user_id' => $userId, 'year' => $year],
            ['annual_quota' => $defaultQuota, 'used_days' => 0],
        );
    }

    public function findOrCreateForUpdate(int $userId, int $year, int $defaultQuota): LeaveBalance
    {
        $balance = LeaveBalance::query()
            ->where('user_id', $userId)
            ->where('year', $year)
            ->lockForUpdate()
            ->first();

        if ($balance !== null) {
            return $balance;
        }

        LeaveBalance::query()->create([
            'user_id' => $userId,
            'year' => $year,
            'annual_quota' => $defaultQuota,
            'used_days' => 0,
        ]);

        return LeaveBalance::query()
            ->where('user_id', $userId)
            ->where('year', $year)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function incrementUsedDays(LeaveBalance $balance, int $days): LeaveBalance
    {
        $balance->increment('used_days', $days);

        return $balance->refresh();
    }
}
