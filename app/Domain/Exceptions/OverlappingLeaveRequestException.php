<?php

namespace App\Domain\Exceptions;

final class OverlappingLeaveRequestException extends DomainException
{
    public function __construct(string $startDate, string $endDate)
    {
        parent::__construct(
            message: "Leave request dates ({$startDate} to {$endDate}) overlap with an existing pending or approved leave request.",
            errorCode: 'OVERLAPPING_LEAVE_REQUEST',
            statusCode: 422,
            meta: [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        );
    }
}
