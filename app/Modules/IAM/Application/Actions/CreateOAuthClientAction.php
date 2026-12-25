<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\CreateOAuthClientData;
use App\Modules\IAM\Application\Services\OAuthClientService;

final class CreateOAuthClientAction
{
    public function __construct(
        private readonly OAuthClientService $oauthClientService,
    ) {}

    /**
     * @return array{client: \App\Modules\IAM\Infrastructure\Eloquent\OAuthClient, client_secret: string}
     */
    public function execute(CreateOAuthClientData $data, ?string $actorId = null): array
    {
        return $this->oauthClientService->create($data, $actorId);
    }
}
