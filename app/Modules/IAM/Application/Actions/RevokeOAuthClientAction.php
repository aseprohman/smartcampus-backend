<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\OAuthClientService;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;

final class RevokeOAuthClientAction
{
    public function __construct(
        private readonly OAuthClientService $oauthClientService,
    ) {}

    public function execute(OAuthClient $client, ?string $actorId = null, ?string $reason = null): OAuthClient
    {
        return $this->oauthClientService->revoke($client, $actorId, $reason);
    }
}
