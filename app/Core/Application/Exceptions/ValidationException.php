<?php

namespace App\Core\Application\Exceptions;

use App\Core\Shared\Enums\ErrorCode;

final class ValidationException extends ApiException
{
    public function __construct(
        string $message = 'Validation failed.',
        array $errors = [],
        ?string $code = null
    ) {
        parent::__construct(
            message: $message,
            statusCode: 422,
            errorCode: $code ?? ErrorCode::VALIDATION_ERROR->value,
            errors: $errors
        );
    }
}
