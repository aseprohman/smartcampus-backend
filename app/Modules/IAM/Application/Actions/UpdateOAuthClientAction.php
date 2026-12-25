<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\UpdateOAuthClientData;
use App\Modules\IAM\Application\Services\OAuthClientService;
use App\Modules\IAM\Infrastructure\Eloquent\OAuthClient;

final class UpdateOAuthClientAction
{
    public function __construct(
        private readonly OAuthClientService $oauthClientService,
    ) {}

    public function execute(OAuthClient $client, UpdateOAuthClientData $data, ?string $actorId = null): OAuthClient
    {
        return $this->oauthClientService->update($client, $data, $actorId);
    }
}
