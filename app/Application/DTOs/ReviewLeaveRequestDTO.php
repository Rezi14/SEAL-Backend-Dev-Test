<?php

namespace App\Application\DTOs;

final readonly class ReviewLeaveRequestDTO
{
    public function __construct(
        public int $leaveRequestId,
        public int $adminId,
        public ?string $reviewNote = null,
    ) {}
}
