<?php

namespace App\Application\DTOs;

use Illuminate\Http\UploadedFile;

final readonly class SubmitLeaveRequestDTO
{
    public function __construct(
        public int $userId,
        public string $startDate,
        public string $endDate,
        public string $reason,
        public UploadedFile $attachment,
    ) {}
}
