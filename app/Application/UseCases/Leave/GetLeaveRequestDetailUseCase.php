<?php

namespace App\Application\UseCases\Leave;

use App\Domain\Exceptions\ForbiddenActionException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Infrastructure\Persistence\Models\LeaveRequest;
use App\Infrastructure\Persistence\Models\User;

final readonly class GetLeaveRequestDetailUseCase
{
    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRequests,
    ) {}

    public function execute(int $leaveRequestId, User $actor, bool $requireAdminScope = false): LeaveRequest
    {
        $leaveRequest = $this->leaveRequests->findById($leaveRequestId, [
            'user',
            'reviewer',
            'statusLogs.actor',
        ]);

        if ($leaveRequest === null) {
            throw new ResourceNotFoundException('Leave request', $leaveRequestId);
        }

        if (! $requireAdminScope && ! $actor->isAdmin() && $leaveRequest->user_id !== $actor->id) {
            throw new ForbiddenActionException('You can only view your own leave requests.');
        }

        return $leaveRequest;
    }
}
