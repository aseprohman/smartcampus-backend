<?php

namespace App\Core\Application\Exceptions;

use RuntimeException;
use Throwable;

class ApiException extends RuntimeException
{
    public function __construct(
        string $message = 'Application error.',
        private readonly int $statusCode = 400,
        private readonly ?string $errorCode = null,
        private readonly array $errors = [],
        ?Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function errorCode(): ?string
    {
        return $this->errorCode;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
