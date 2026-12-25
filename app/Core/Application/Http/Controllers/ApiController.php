<?php

namespace App\Core\Application\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Application\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class ApiController extends Controller
{
    public const DESCRIPTION = 'Base controller API core.';

    protected function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return ApiResponse::success($data, $message, $status, $meta);
    }

    protected function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
        array $meta = []
    ): JsonResponse {
        return ApiResponse::created($data, $message, $meta);
    }

    protected function paginated(
        LengthAwarePaginator $paginator,
        mixed $resourceCollection = null,
        string $message = 'OK'
    ): JsonResponse {
        return ApiResponse::paginated($paginator, $resourceCollection, $message);
    }

    protected function error(
        string $message,
        int $status = 400,
        array $errors = [],
        ?string $code = null,
        array $meta = []
    ): JsonResponse {
        return ApiResponse::error($message, $status, $errors, $code, $meta);
    }

    protected function noContent(): JsonResponse
    {
        return ApiResponse::noContent();
    }
}
