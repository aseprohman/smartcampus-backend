<?php

namespace App\Core\Application\Exceptions;

use App\Core\Shared\Enums\ErrorCode;

final class ConflictException extends ApiException
{
    public function __construct(
        string $message = 'Resource conflict.',
        array $errors = [],
        ?string $code = null
    ) {
        parent::__construct(
            message: $message,
            statusCode: 409,
            errorCode: $code ?? ErrorCode::CONFLICT->value,
            errors: $errors
        );
    }
}
