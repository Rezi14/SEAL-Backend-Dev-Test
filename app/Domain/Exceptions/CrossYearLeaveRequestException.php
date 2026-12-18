<?php

namespace App\Domain\Exceptions;

final class CrossYearLeaveRequestException extends DomainException
{
    public function __construct(int $startYear, int $endYear)
    {
        parent::__construct(
            message: "Leave requests cannot span across different calendar years ({$startYear} to {$endYear}). Please submit separate requests for each calendar year.",
            errorCode: 'CROSS_YEAR_LEAVE_REQUEST',
            statusCode: 422,
            meta: [
                'start_year' => $startYear,
                'end_year' => $endYear,
            ],
        );
    }
}
