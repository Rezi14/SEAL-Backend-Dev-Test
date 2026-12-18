<?php

namespace App\Application\UseCases\Leave;

use App\Domain\Exceptions\ForbiddenActionException;
use App\Domain\Exceptions\ResourceNotFoundException;
use App\Domain\Repositories\LeaveRequestRepositoryInterface;
use App\Domain\Storage\FileStorageInterface;
use App\Infrastructure\Persistence\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class DownloadAttachmentUseCase
{
    public function __construct(
        private LeaveRequestRepositoryInterface $leaveRequests,
        private FileStorageInterface $fileStorage,
    ) {}

    public function execute(int $leaveRequestId, User $actor): StreamedResponse
    {
        $leaveRequest = $this->leaveRequests->findById($leaveRequestId);

        if ($leaveRequest === null) {
            throw new ResourceNotFoundException('Leave request', $leaveRequestId);
        }

        if (! $actor->isAdmin() && $leaveRequest->user_id !== $actor->id) {
            throw new ForbiddenActionException('You are not authorized to access this attachment.');
        }

        if (! $this->fileStorage->exists($leaveRequest->attachment_path)) {
            throw new ResourceNotFoundException('Attachment file', $leaveRequestId);
        }

        return $this->fileStorage->download(
            path: $leaveRequest->attachment_path,
            downloadName: $leaveRequest->attachment_original_name,
        );
    }
}
