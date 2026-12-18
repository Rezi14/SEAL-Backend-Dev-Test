<?php

namespace Tests\Unit;

use App\Domain\Services\WorkingDaysCalculator;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class WorkingDaysCalculatorTest extends TestCase
{
    private WorkingDaysCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new WorkingDaysCalculator();
    }

    public function test_single_weekday_counts_as_one(): void
    {
        // 2026-06-01 is Monday
        $days = $this->calculator->count(
            new DateTimeImmutable('2026-06-01'),
            new DateTimeImmutable('2026-06-01'),
        );

        $this->assertSame(1, $days);
    }

    public function test_full_work_week_counts_as_five(): void
    {
        // 2026-06-01 (Mon) to 2026-06-05 (Fri)
        $days = $this->calculator->count(
            new DateTimeImmutable('2026-06-01'),
            new DateTimeImmutable('2026-06-05'),
        );

        $this->assertSame(5, $days);
    }

    public function test_range_spanning_weekend_excludes_saturday_and_sunday(): void
    {
        // 2026-06-05 (Fri) to 2026-06-09 (Tue) -> Fri, Mon, Tue = 3
        $days = $this->calculator->count(
            new DateTimeImmutable('2026-06-05'),
            new DateTimeImmutable('2026-06-09'),
        );

        $this->assertSame(3, $days);
    }

    public function test_weekend_only_range_counts_as_zero(): void
    {
        // 2026-06-06 (Sat) to 2026-06-07 (Sun)
        $days = $this->calculator->count(
            new DateTimeImmutable('2026-06-06'),
            new DateTimeImmutable('2026-06-07'),
        );

        $this->assertSame(0, $days);
    }

    public function test_end_date_before_start_date_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->count(
            new DateTimeImmutable('2026-06-10'),
            new DateTimeImmutable('2026-06-05'),
        );
    }
}
