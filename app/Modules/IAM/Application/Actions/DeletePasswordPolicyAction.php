<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;

final readonly class DeletePasswordPolicyAction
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

            $this->assertDeletable($passwordPolicy);

            $passwordPolicy->updated_by = $actorId;
            $passwordPolicy->deleted_by = $actorId;
            $passwordPolicy->saveOrFail();
            $passwordPolicy->delete();

            return $passwordPolicy->refresh();
        });

        $this->auditLogger->log(
            action: 'iam.password_policy.deleted',
            actorId: $actorId,
            entityType: 'iam_password_policy',
            entityId: (string) $passwordPolicy->getKey(),
            before: $before,
            after: $passwordPolicy->toArray(),
            summary: 'IAM password policy deleted',
        );

        return $passwordPolicy;
    }

    private function assertDeletable(IamPasswordPolicies $passwordPolicy): void
    {
        if ($passwordPolicy->isDefaultPolicy()) {
            throw new ApiException(
                'Default password policy cannot be deleted.',
                409,
                ErrorCode::CONFLICT->value
            );
        }

        $assignedActiveUsers = $passwordPolicy->users()
            ->whereNull('deleted_at')
            ->where('status', 'active')
            ->count();

        if ($assignedActiveUsers > 0) {
            throw new ApiException(
                'Password policy cannot be deleted while assigned to active users.',
                422,
                ErrorCode::BUSINESS_RULE_VIOLATION->value
            );
        }
    }
}
