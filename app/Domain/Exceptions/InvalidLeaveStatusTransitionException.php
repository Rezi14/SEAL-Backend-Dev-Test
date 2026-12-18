<?php

namespace App\Domain\Exceptions;

final class InvalidLeaveStatusTransitionException extends DomainException
{
    public function __construct(string $currentStatus, string $targetStatus)
    {
        parent::__construct(
            message: "Cannot transition leave request from '{$currentStatus}' to '{$targetStatus}'. Only pending requests can be processed.",
            errorCode: 'INVALID_STATUS_TRANSITION',
            statusCode: 409,
            meta: [
                'current_status' => $currentStatus,
                'target_status' => $targetStatus,
            ],
        );
    }
}
