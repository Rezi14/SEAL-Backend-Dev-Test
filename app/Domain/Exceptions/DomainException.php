<?php

namespace App\Domain\Exceptions;

use RuntimeException;

abstract class DomainException extends RuntimeException
{
    public function __construct(
        string $message,
        protected readonly string $errorCode = 'DOMAIN_ERROR',
        protected readonly int $statusCode = 422,
        protected readonly array $meta = [],
    ) {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getMeta(): array
    {
        return $this->meta;
    }
}
