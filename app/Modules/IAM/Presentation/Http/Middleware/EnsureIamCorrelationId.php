<?php

namespace App\Modules\IAM\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class EnsureIamCorrelationId
{
    private const REQUEST_ID_HEADER = 'X-Request-Id';

    private const CORRELATION_ID_HEADER = 'X-Correlation-Id';

    private const MAX_HEADER_LENGTH = 64;

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $this->resolveCorrelationId($request);

        $request->attributes->set('correlation_id', $correlationId);
        $request->attributes->set('iam.correlation_id', $correlationId);
        $request->headers->set(self::REQUEST_ID_HEADER, $correlationId);
        $request->headers->set(self::CORRELATION_ID_HEADER, $correlationId);

        $response = $next($request);
        $response->headers->set(self::REQUEST_ID_HEADER, $correlationId);
        $response->headers->set(self::CORRELATION_ID_HEADER, $correlationId);

        return $response;
    }

    private function resolveCorrelationId(Request $request): string
    {
        $candidates = [
            $request->attributes->get('iam.correlation_id'),
            $request->attributes->get('correlation_id'),
            $request->headers->get(self::REQUEST_ID_HEADER),
            $request->headers->get(self::CORRELATION_ID_HEADER),
        ];

        foreach ($candidates as $candidate) {
            $normalized = trim((string) $candidate);

            if ($this->isValidCorrelationId($normalized)) {
                return $normalized;
            }
        }

        return (string) Str::uuid();
    }

    private function isValidCorrelationId(string $value): bool
    {
        return $value !== ''
            && strlen($value) <= self::MAX_HEADER_LENGTH
            && Str::isUuid($value);
    }
}
