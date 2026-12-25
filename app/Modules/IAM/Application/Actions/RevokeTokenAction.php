<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\SecurityEventService;
use App\Modules\IAM\Infrastructure\OAuth\PassportTokenRevoker;

final class RevokeTokenAction
{
    public function __construct(
        private readonly PassportTokenRevoker $tokenRevoker,
        private readonly SecurityEventService $securityEvents,
    ) {
    }

    /**
     * @return array{type:string, access_token:mixed, refresh_token:mixed, family:mixed}
     */
    public function __invoke(string $token, array $context = []): array
    {
        $result = $this->tokenRevoker->revokeAccessToken($token);

        $this->securityEvents->log(
            eventType: 'token_revoked',
            action: 'revoke',
            status: 'success',
            actorId: null,
            entityType: null,
            entityId: null,
            metadata: [
                'client_id' => $context['client_id'] ?? null,
                'guard' => $context['guard'] ?? null,
            ],
            summary: 'Passport access token revoked'
        );

        return $result;
    }
}
