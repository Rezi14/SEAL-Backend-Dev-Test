<?php

namespace App\Domain\Exceptions;

final class NoWorkingDaysException extends DomainException
{
    public function __construct(string $startDate, string $endDate)
    {
        parent::__construct(
            message: "The selected date range ({$startDate} to {$endDate}) contains 0 working days (Monday–Friday).",
            errorCode: 'NO_WORKING_DAYS',
            statusCode: 422,
            meta: [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        );
    }
}
