<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;

final readonly class SetDefaultPasswordPolicyAction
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

            if (! $passwordPolicy->isActive()) {
                throw new ApiException(
                    'Only active password policy can be set as default.',
                    422,
                    ErrorCode::BUSINESS_RULE_VIOLATION->value
                );
            }

            $before = IamPasswordPolicies::query()
                ->where('is_default', true)
                ->get()
                ->map->toArray()
                ->all();

            IamPasswordPolicies::query()
                ->where('is_default', true)
                ->whereKeyNot($passwordPolicy->getKey())
                ->update([
                    'is_default' => false,
                    'updated_at' => now(),
                    'updated_by' => $actorId,
                ]);

            $passwordPolicy->is_default = true;
            $passwordPolicy->status = 'active';
            $passwordPolicy->updated_by = $actorId;
            $passwordPolicy->saveOrFail();

            return $passwordPolicy->refresh();
        });

        $this->auditLogger->log(
            action: 'iam.password_policy.set_default',
            actorId: $actorId,
            entityType: 'iam_password_policy',
            entityId: (string) $passwordPolicy->getKey(),
            before: ['previous_defaults' => $before],
            after: $passwordPolicy->toArray(),
            summary: 'IAM password policy set as default',
        );

        return $passwordPolicy;
    }
}
