<?php

namespace App\Domain\Exceptions;

final class ResourceNotFoundException extends DomainException
{
    public function __construct(string $resource, int|string $identifier)
    {
        parent::__construct(
            message: "{$resource} with identifier '{$identifier}' was not found.",
            errorCode: 'RESOURCE_NOT_FOUND',
            statusCode: 404,
            meta: [
                'resource' => $resource,
                'identifier' => $identifier,
            ],
        );
    }
}
