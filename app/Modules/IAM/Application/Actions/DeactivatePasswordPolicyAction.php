<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;

final readonly class DeactivatePasswordPolicyAction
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

            if ($passwordPolicy->isDefaultPolicy()) {
                throw new ApiException(
                    'Default password policy cannot be deactivated.',
                    409,
                    ErrorCode::CONFLICT->value
                );
            }

            $passwordPolicy->status = 'inactive';
            $passwordPolicy->updated_by = $actorId;
            $passwordPolicy->saveOrFail();

            return $passwordPolicy->refresh();
        });

        $this->auditLogger->log(
            action: 'iam.password_policy.deactivated',
            actorId: $actorId,
            entityType: 'iam_password_policy',
            entityId: (string) $passwordPolicy->getKey(),
            before: $before,
            after: $passwordPolicy->toArray(),
            summary: 'IAM password policy deactivated',
        );

        return $passwordPolicy;
    }
}
