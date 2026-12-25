<?php

namespace App\Core\Application\Exceptions;

use App\Core\Shared\Enums\ErrorCode;

final class BusinessRuleException extends ApiException
{
    public function __construct(
        string $message = 'Business rule violation.',
        array $errors = [],
        ?string $code = null
    ) {
        parent::__construct(
            message: $message,
            statusCode: 422,
            errorCode: $code ?? ErrorCode::BUSINESS_RULE_VIOLATION->value,
            errors: $errors
        );
    }
}
