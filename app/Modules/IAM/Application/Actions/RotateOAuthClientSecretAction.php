<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\OAuthClientService;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;

final class RotateOAuthClientSecretAction
{
    public function __construct(
        private readonly OAuthClientService $oauthClientService,
    ) {}

    /**
     * @return array{client: \App\Modules\IAM\Infrastructure\Eloquent\OAuthClient, client_secret: string}
     */
    public function execute(OAuthClient $client, ?string $actorId = null): array
    {
        return $this->oauthClientService->rotateSecret($client, $actorId);
    }
}
