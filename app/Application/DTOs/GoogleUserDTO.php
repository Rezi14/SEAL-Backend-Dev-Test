<?php

namespace App\Application\DTOs;

final readonly class GoogleUserDTO
{
    public function __construct(
        public string $googleId,
        public string $name,
        public string $email,
        public ?string $avatar = null,
    ) {}
}
