<?php

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Enums\LeaveStatus;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class EloquentLeaveRequestRepository implements LeaveRequestRepositoryInterface
{
    public function create(array $attributes): LeaveRequest
    {
        return LeaveRequest::query()->create($attributes);
    }

    public function findById(int $id, array $relations = []): ?LeaveRequest
    {
        return LeaveRequest::query()->with($relations)->find($id);
    }

    public function findByIdForUpdate(int $id): ?LeaveRequest
    {
        return LeaveRequest::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function hasOverlappingRequest(int $userId, string $startDate, string $endDate): bool
    {
        return LeaveRequest::query()
            ->where('user_id', $userId)
            ->whereIn('status', [LeaveStatus::Pending->value, LeaveStatus::Approved->value])
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->exists();
    }

    public function paginateForUser(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = LeaveRequest::query()
            ->with(['reviewer'])
            ->where('user_id', $userId);

        $this->applyCommonFilters($query, $filters);

        return $query->latest('created_at')->paginate($perPage);
    }

    public function paginateAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = LeaveRequest::query()
            ->with(['user', 'reviewer']);

        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $this->applyCommonFilters($query, $filters);

        return $query->latest('created_at')->paginate($perPage);
    }

    public function update(LeaveRequest $leaveRequest, array $attributes): LeaveRequest
    {
        $leaveRequest->update($attributes);

        return $leaveRequest->refresh();
    }

    private function applyCommonFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['year'])) {
            $year = (int) $filters['year'];
            $query->whereDate('start_date', '>=', "{$year}-01-01")
                ->whereDate('start_date', '<=', "{$year}-12-31");
        }
    }
}
