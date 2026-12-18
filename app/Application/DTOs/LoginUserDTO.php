<?php

namespace App\Application\DTOs;

final readonly class LoginUserDTO
{
    public function __construct(
        public string $email,
        public string $password,
        public string $deviceName = 'api-token',
    ) {}
}
