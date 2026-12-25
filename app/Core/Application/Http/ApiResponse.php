<?php

namespace App\Core\Application\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class ApiResponse
{
    private const REQUEST_ID_HEADER = 'X-Request-Id';

    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => self::meta($meta),
        ], $status);
    }

    public static function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
        array $meta = []
    ): JsonResponse {
        return self::success($data, $message, 201, $meta);
    }

    public static function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    public static function paginated(
        LengthAwarePaginator $paginator,
        mixed $resourceCollection = null,
        string $message = 'OK'
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceCollection ?? $paginator->items(),
            'meta' => self::meta([
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'has_more_pages' => $paginator->hasMorePages(),
                ],
            ]),
        ]);
    }

    public static function error(
        string $message,
        int $status = 400,
        array|Collection $errors = [],
        ?string $code = null,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors instanceof Collection ? $errors->toArray() : $errors,
            'meta' => self::meta($meta),
        ], $status);
    }

    private static function meta(array $meta = []): object
    {
        $requestId = request()?->header(self::REQUEST_ID_HEADER);

        if ($requestId !== null && $requestId !== '') {
            $meta['correlation_id'] = $requestId;
        }

        return (object) $meta;
    }
}
