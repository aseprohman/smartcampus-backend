<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\VerifyMfaData;
use App\Modules\IAM\Application\Services\AuthService;

final class VerifyMfaAction
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(VerifyMfaData $data, array $context = []): array
    {
        return $this->authService->verifyMfa($data, $context);
    }
}
