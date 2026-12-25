<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;

final readonly class ActivatePasswordPolicyAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
    ) {}

    public function execute(string $passwordPolicyId, ?string $actorId = null): IamPasswordPolicies
    {
        $before = [];

        $passwordPolicy = $this->transactions->run(function () use ($passwordPolicyId, $actorId, &$before): IamPasswordPolicies {
            /** @var PasswordPolicy $passwordPolicy */
            $passwordPolicy = IamPasswordPolicies::query()->lockForUpdate()->findOrFail($passwordPolicyId);
            $before = $passwordPolicy->toArray();

            $passwordPolicy->status = 'active';
            $passwordPolicy->updated_by = $actorId;
            $passwordPolicy->saveOrFail();

            return $passwordPolicy->refresh();
        });

        $this->auditLogger->log(
            action: 'iam.password_policy.activated',
            actorId: $actorId,
            entityType: 'iam_password_policy',
            entityId: (string) $passwordPolicy->getKey(),
            before: $before,
            after: $passwordPolicy->toArray(),
            summary: 'IAM password policy activated',
        );

        return $passwordPolicy;
    }
}
