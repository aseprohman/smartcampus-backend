<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\AuthenticatedTokenResponseBuilder;
use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\OAuth\PassportTokenIssuer;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser as JwtParser;
use Laravel\Passport\Passport;
use Throwable;

final class RefreshTokenAction
{
    public function __construct(
        private readonly PassportTokenIssuer $passportTokens,
        private readonly AuthenticatedTokenResponseBuilder $authResponses,
        private readonly SecurityEventService $securityEvents,
    ) {}

    /**
     * @param array{refresh_token:string,client_id?:?string,guard?:?string,device_name?:?string,remember_me?:bool} $data
     * @return array<string, mixed>
     */
    public function __invoke(array $data, array $context = []): array
    {
        try {
            $tokenResult = $this->passportTokens->refreshToken(
                refreshToken: (string) $data['refresh_token'],
                scopes: [],
                context: array_merge($context, [
                    'client_id' => $data['client_id'] ?? null,
                    'guard' => $data['guard'] ?? null,
                    'device_name' => $data['device_name'] ?? null,
                ]),
            );

            $this->securityEvents->log(
                eventType: 'token_refreshed',
                action: 'refresh',
                status: 'success',
                actorId: null,
                entityType: null,
                entityId: null,
                metadata: [
                    'client_id' => $context['client_id'] ?? $data['client_id'] ?? null,
                    'guard' => $context['guard'] ?? $data['guard'] ?? null,
                ],
                summary: 'Passport refresh token exchanged'
            );

            $user = $this->resolveUserFromAccessToken($tokenResult->accessToken);

            return $this->authResponses->build(
                user: $user,
                tokenResult: $tokenResult,
                session: null,
            );
        } catch (Throwable $throwable) {
            $this->securityEvents->log(
                eventType: 'refresh_token_failed',
                action: 'refresh',
                status: 'failed',
                actorId: null,
                entityType: null,
                entityId: null,
                metadata: [
                    'client_id' => $context['client_id'] ?? $data['client_id'] ?? null,
                    'guard' => $context['guard'] ?? $data['guard'] ?? null,
                ],
                summary: 'Passport refresh token exchange failed'
            );

            if ($throwable instanceof ApiException) {
                throw $throwable;
            }

            throw $throwable;
        }
    }

    private function resolveUserFromAccessToken(string $plainAccessToken): IamUsers
    {
        try {
            $parsed = (new JwtParser(new JoseEncoder()))->parse($plainAccessToken);
            $accessTokenId = (string) $parsed->claims()->get('jti');
        } catch (Throwable) {
            throw new ApiException('OAuth token issuance failed.', 500, ErrorCode::INTERNAL_SERVER_ERROR->value);
        }

        $accessToken = Passport::token()->newQuery()->find($accessTokenId);
        $passportIdentifier = $accessToken?->user_id;

        $user = filled($passportIdentifier)
            ? IamUsers::query()->wherePassportIdentifier((string) $passportIdentifier)->first()
            : null;

        if (! $user instanceof IamUsers) {
            throw new ApiException('OAuth token issuance failed.', 500, ErrorCode::INTERNAL_SERVER_ERROR->value);
        }

        return $user;
    }
}
