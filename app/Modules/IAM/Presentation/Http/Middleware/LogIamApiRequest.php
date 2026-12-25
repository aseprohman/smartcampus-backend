<?php

namespace App\Modules\IAM\Presentation\Http\Middleware;

use App\Modules\IAM\Application\Services\IamApiRequestLoggerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class LogIamApiRequest
{
    public function __construct(
        private IamApiRequestLoggerService $logger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $response = $next($request);

        if (! $this->shouldLog($request)) {
            return $response;
        }

        $route = $request->route();
        $this->logger->log([
            'correlation_id' => $request->attributes->get('iam.correlation_id') ?? $request->attributes->get('correlation_id'),
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'actor_type' => $request->user() !== null ? 'user' : null,
            'method' => strtoupper($request->method()),
            'route_name' => $route?->getName(),
            'path' => $request->path(),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_size' => $this->requestSize($request),
            'response_size' => $this->responseSize($response),
        ]);

        return $response;
    }

    private function shouldLog(Request $request): bool
    {
        if (! (bool) config('audit.api_request.enabled', true)) {
            return false;
        }

        foreach ((array) config('audit.api_request.exclude_paths', []) as $excludedPath) {
            $excludedPath = trim((string) $excludedPath);

            if ($excludedPath !== '' && $request->is($excludedPath)) {
                return false;
            }
        }

        $sampleRate = (float) config('audit.api_request.sample_rate', 1.0);

        if ($sampleRate <= 0) {
            return false;
        }

        if ($sampleRate >= 1) {
            return true;
        }

        return mt_rand() / mt_getrandmax() <= $sampleRate;
    }

    private function requestSize(Request $request): ?int
    {
        $contentLength = $request->headers->get('Content-Length');

        if (is_numeric($contentLength)) {
            return (int) $contentLength;
        }

        $content = $request->getContent();

        if (! is_string($content)) {
            return null;
        }

        return strlen($content);
    }

    private function responseSize(Response $response): ?int
    {
        $contentLength = $response->headers->get('Content-Length');

        if (is_numeric($contentLength)) {
            return (int) $contentLength;
        }

        try {
            $content = $response->getContent();
        } catch (\Throwable) {
            return null;
        }

        if (! is_string($content)) {
            return null;
        }

        return strlen($content);
    }
}
