<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\DTO\LoginData;
use App\Modules\IAM\Application\Services\AuthService;

final class LoginAction
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(LoginData $data, array $context = []): array
    {
        return $this->authService->login($data, $context);
    }
}
