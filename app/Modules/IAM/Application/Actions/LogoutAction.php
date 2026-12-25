<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\AuthService;

final class LogoutAction
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(array $context = []): array
    {
        return $this->authService->logout($context);
    }
}
