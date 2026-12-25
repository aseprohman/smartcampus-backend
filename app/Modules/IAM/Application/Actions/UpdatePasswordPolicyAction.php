<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\UpdatePasswordPolicyData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final readonly class UpdatePasswordPolicyAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
    ) {}

    public function execute(string $passwordPolicyId, UpdatePasswordPolicyData $data, ?string $actorId = null): IamPasswordPolicies
    {
        $before = [];

        $passwordPolicy = $this->transactions->run(function () use ($passwordPolicyId, $data, $actorId, &$before): IamPasswordPolicies {
            /** @var PasswordPolicy $passwordPolicy */
            $passwordPolicy = IamPasswordPolicies::query()->lockForUpdate()->findOrFail($passwordPolicyId);
            $before = $passwordPolicy->toArray();

            $nextStatus = $data->status ?? $passwordPolicy->status;
            $nextDefault = $data->isDefault ?? $passwordPolicy->is_default;

            $this->assertUpdateState($passwordPolicy, $nextStatus, $nextDefault);

            if ($nextDefault) {
                IamPasswordPolicies::query()
                    ->where('is_default', true)
                    ->whereKeyNot($passwordPolicy->getKey())
                    ->update([
                        'is_default' => false,
                        'updated_at' => now(),
                        'updated_by' => $actorId,
                    ]);
            }

            if ($data->code !== null) {
                $passwordPolicy->code = Str::lower(trim($data->code));
            }

            foreach ([
                'name' => 'name',
                'description' => 'description',
                'minLength' => 'min_length',
                'maxLength' => 'max_length',
                'requireUppercase' => 'require_uppercase',
                'requireLowercase' => 'require_lowercase',
                'requireNumbers' => 'require_numbers',
                'requireSymbols' => 'require_symbols',
                'passwordHistoryCount' => 'password_history_count',
                'minAgeDays' => 'min_age_days',
                'maxAgeDays' => 'max_age_days',
                'lockoutAttempts' => 'lockout_attempts',
                'lockoutDurationMinutes' => 'lockout_duration_minutes',
                'status' => 'status',
                'isDefault' => 'is_default',
                'metadata' => 'metadata',
            ] as $property => $column) {
                if ($data->{$property} !== null) {
                    $passwordPolicy->{$column} = $data->{$property};
                }
            }

            $passwordPolicy->updated_by = $actorId;
            $passwordPolicy->saveOrFail();

            return $passwordPolicy->refresh();
        });

        $this->auditLogger->log(
            action: 'iam.password_policy.updated',
            actorId: $actorId,
            entityType: 'iam_password_policy',
            entityId: (string) $passwordPolicy->getKey(),
            before: $before,
            after: $passwordPolicy->toArray(),
            metadata: Arr::only($passwordPolicy->toArray(), ['code', 'status', 'is_default']),
            summary: 'IAM password policy updated',
        );

        return $passwordPolicy;
    }

    private function assertUpdateState(IamPasswordPolicies $passwordPolicy, string $nextStatus, bool $nextDefault): void
    {
        if ($nextDefault && $nextStatus !== 'active') {
            throw new ApiException(
                'Default password policy must be active.',
                422,
                ErrorCode::BUSINESS_RULE_VIOLATION->value
            );
        }

        if ($passwordPolicy->isDefaultPolicy() && ! $nextDefault) {
            throw new ApiException(
                'Default password policy cannot be unset directly. Use set default on another active policy.',
                409,
                ErrorCode::CONFLICT->value
            );
        }

        if ($passwordPolicy->isDefaultPolicy() && $nextStatus !== 'active') {
            throw new ApiException(
                'Default password policy cannot be deactivated.',
                409,
                ErrorCode::CONFLICT->value
            );
        }
    }
}
