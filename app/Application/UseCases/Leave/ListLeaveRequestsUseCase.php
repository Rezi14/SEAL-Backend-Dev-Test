<?php

namespace App\Application\UseCases\Leave;

use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListLeaveRequestsUseCase
{
    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRequests,
    ) {}

    public function forEmployee(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->leaveRequests->paginateForUser($userId, $filters, $perPage);
    }

    public function forAdmin(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->leaveRequests->paginateAll($filters, $perPage);
    }
}
