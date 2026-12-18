<?php

namespace App\Domain\Exceptions;

final class InvalidCredentialsException extends DomainException
{
    public function __construct(string $message = 'Invalid email or password.')
    {
        parent::__construct(
            message: $message,
            errorCode: 'INVALID_CREDENTIALS',
            statusCode: 401,
        );
    }
}
