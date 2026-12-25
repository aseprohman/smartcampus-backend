<?php

namespace App\Core\Workflow\Domain\Exceptions;

use App\Core\Application\Http\ApiResponse;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use RuntimeException;

final class WorkflowException extends RuntimeException implements Responsable
{
    /** @param array<string, mixed> $details */
    public function __construct(
        string $message,
        public readonly string $errorCode = 'WORKFLOW_ERROR',
        public readonly int $httpStatus = 422,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public function toResponse($request): JsonResponse
    {
        return ApiResponse::error($this->getMessage(), $this->httpStatus, $this->details, $this->errorCode);
    }
}
