<?php

namespace App\Domain\Exceptions;

final class InsufficientLeaveQuotaException extends DomainException
{
    public function __construct(int $requestedDays, int $remainingDays, int $year)
    {
        parent::__construct(
            message: "Insufficient leave quota for {$year}. Requested {$requestedDays} working day(s), but only {$remainingDays} day(s) remaining.",
            errorCode: 'INSUFFICIENT_LEAVE_QUOTA',
            statusCode: 422,
            meta: [
                'requested_days' => $requestedDays,
                'remaining_days' => $remainingDays,
                'year' => $year,
            ],
        );
    }
}
