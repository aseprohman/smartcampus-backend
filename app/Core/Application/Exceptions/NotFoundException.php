<?php

namespace App\Core\Application\Exceptions;

use App\Core\Shared\Enums\ErrorCode;

final class NotFoundException extends ApiException
{
    public function __construct(
        string $message = 'Resource not found.',
        array $errors = [],
        ?string $code = null
    ) {
        parent::__construct(
            message: $message,
            statusCode: 404,
            errorCode: $code ?? ErrorCode::NOT_FOUND->value,
            errors: $errors
        );
    }
}
