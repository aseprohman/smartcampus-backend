<?php

namespace App\Modules\IAM\Application\Actions;

use App\Modules\IAM\Application\Services\SessionService;
use App\Modules\IAM\Infrastructure\Eloquent\IamSessions;

final class RevokeSessionAction
{
    public function __construct(
        private readonly SessionService $sessionService,
    ) {}

    /**
     * @return array{session: Session}
     */
    public function __invoke(IamSessions|string $session, array $context = []): array
    {
        return [
            'session' => $this->sessionService->revoke($session, $context, 'manual'),
        ];
    }
}
