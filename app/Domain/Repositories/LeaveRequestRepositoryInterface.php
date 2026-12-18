<?php

namespace App\Domain\Repositories;

use App\Infrastructure\Persistence\Models\LeaveRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface LeaveRequestRepositoryInterface
{
    public function create(array $attributes): LeaveRequest;

    public function findById(int $id, array $relations = []): ?LeaveRequest;

    public function findByIdForUpdate(int $id): ?LeaveRequest;

    public function hasOverlappingRequest(int $userId, string $startDate, string $endDate): bool;

    public function paginateForUser(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function paginateAll(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function update(LeaveRequest $leaveRequest, array $attributes): LeaveRequest;
}
