<?php

namespace App\Modules\IAM\Presentation\Http\Middleware;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureOAuthClient
{
    public function __construct(
        private OAuthClientRepositoryInterface $clients,
        private SecurityEventService $securityEvents,
    ) {}

    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $required = strtolower(trim($mode)) !== 'optional';
        $clientId = $this->resolveClientId($request);

        if ($clientId === '') {
            if (! $required) {
                return $next($request);
            }

            $this->logSecurityBoundary($request, 'iam.oauth_client.missing', 'failed');
            throw new ApiException('OAuth client is required.', 422, ErrorCode::VALIDATION_ERROR->value, [
                'client_id' => ['The client id field is required.'],
            ]);
        }

        $client = $this->clients->findActiveByClientId($clientId);

        if (! $client instanceof OAuthClient) {
            $this->logSecurityBoundary($request, 'iam.oauth_client.invalid', 'failed', $clientId);
            throw new ApiException('Invalid OAuth client.', 401, ErrorCode::UNAUTHENTICATED->value);
        }

        $request->attributes->set('oauth_client', $client);
        $request->attributes->set('oauth_client_id', (string) $client->id);

        return $next($request);
    }

    private function resolveClientId(Request $request): string
    {
        $candidates = [
            $request->route('client_id'),
            $request->route('client'),
            $request->input('client_id'),
            $request->query('client_id'),
            $request->header('X-Client-Id'),
            $request->header('X-OAuth-Client-Id'),
        ];

        foreach ($candidates as $candidate) {
            $value = trim((string) $candidate);

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function logSecurityBoundary(Request $request, string $action, string $status, ?string $clientId = null): void
    {
        $route = $request->route();

        $this->securityEvents->log(
            eventType: 'oauth_client',
            action: $action,
            status: $status,
            actorId: $this->normalizeNullableString($request->user()?->getAuthIdentifier()),
            metadata: array_filter([
                'route_name' => $route?->getName(),
                'route_uri' => $route?->uri(),
                'path' => $request->path(),
                'method' => strtoupper($request->method()),
                'client_id' => $clientId,
                'guard' => 'api',
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        );
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
