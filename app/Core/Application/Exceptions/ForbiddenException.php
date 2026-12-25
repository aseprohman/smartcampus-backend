<?php

namespace App\Core\Application\Exceptions;

use App\Core\Shared\Enums\ErrorCode;

final class ForbiddenException extends ApiException
{
    public function __construct(
        string $message = 'Forbidden.',
        array $errors = [],
        ?string $code = null
    ) {
        parent::__construct(
            message: $message,
            statusCode: 403,
            errorCode: $code ?? ErrorCode::FORBIDDEN->value,
            errors: $errors
        );
    }
}
