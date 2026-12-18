<?php

namespace App\Domain\Services;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use InvalidArgumentException;

final class WorkingDaysCalculator
{
    /**
     * Calculate the number of working days (Monday–Friday), inclusive of start and end dates.
     */
    public function count(DateTimeImmutable $startDate, DateTimeImmutable $endDate): int
    {
        $start = $startDate->setTime(0, 0, 0);
        $end = $endDate->setTime(0, 0, 0);

        if ($end < $start) {
            throw new InvalidArgumentException('End date must be greater than or equal to start date.');
        }

        $period = new DatePeriod(
            $start,
            new DateInterval('P1D'),
            $end->modify('+1 day'),
        );

        $workingDays = 0;

        foreach ($period as $date) {
            $isoDayOfWeek = (int) $date->format('N'); // 1 (Mon) .. 7 (Sun)
            if ($isoDayOfWeek <= 5) {
                $workingDays++;
            }
        }

        return $workingDays;
    }
}
