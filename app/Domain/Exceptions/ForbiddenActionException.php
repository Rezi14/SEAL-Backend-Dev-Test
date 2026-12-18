<?php

namespace App\Domain\Exceptions;

final class ForbiddenActionException extends DomainException
{
    public function __construct(string $message = 'You are not authorized to perform this action.')
    {
        parent::__construct(
            message: $message,
            errorCode: 'FORBIDDEN_ACTION',
            statusCode: 403,
        );
    }
}
