<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\CreatePasswordPolicyData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamPasswordPolicies;
use Illuminate\Support\Str;

final readonly class CreatePasswordPolicyAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
    ) {}

    public function execute(CreatePasswordPolicyData $data, ?string $actorId = null): IamPasswordPolicies
    {
        $passwordPolicy = $this->transactions->run(function () use ($data, $actorId): IamPasswordPolicies {
            $this->assertDefaultStatus($data->isDefault, $data->status);

            if ($data->isDefault === true) {
                IamPasswordPolicies::query()
                    ->where('is_default', true)
                    ->update([
                        'is_default' => false,
                        'updated_at' => now(),
                        'updated_by' => $actorId,
                    ]);
            }

            $passwordPolicy = new IamPasswordPolicies();
            $passwordPolicy->code = Str::lower(trim((string) $data->code));
            $passwordPolicy->name = trim((string) $data->name);
            $passwordPolicy->description = $data->description;
            $passwordPolicy->min_length = $data->minLength ?? 8;
            $passwordPolicy->max_length = $data->maxLength;
            $passwordPolicy->require_uppercase = $data->requireUppercase ?? false;
            $passwordPolicy->require_lowercase = $data->requireLowercase ?? true;
            $passwordPolicy->require_numbers = $data->requireNumbers ?? true;
            $passwordPolicy->require_symbols = $data->requireSymbols ?? false;
            $passwordPolicy->password_history_count = $data->passwordHistoryCount ?? 0;
            $passwordPolicy->min_age_days = $data->minAgeDays ?? 0;
            $passwordPolicy->max_age_days = $data->maxAgeDays;
            $passwordPolicy->lockout_attempts = $data->lockoutAttempts;
            $passwordPolicy->lockout_duration_minutes = $data->lockoutDurationMinutes;
            $passwordPolicy->status = $data->status ?? ($data->isDefault ? 'active' : 'inactive');
            $passwordPolicy->is_default = $data->isDefault ?? false;
            $passwordPolicy->metadata = $data->metadata;
            $passwordPolicy->created_by = $actorId;
            $passwordPolicy->updated_by = $actorId;
            $passwordPolicy->saveOrFail();

            return $passwordPolicy->refresh();
        });

        $this->auditLogger->log(
            action: 'iam.password_policy.created',
            actorId: $actorId,
            entityType: 'iam_password_policy',
            entityId: (string) $passwordPolicy->getKey(),
            after: $passwordPolicy->toArray(),
            metadata: [
                'code' => $passwordPolicy->code,
                'status' => $passwordPolicy->status,
                'is_default' => $passwordPolicy->is_default,
            ],
            summary: 'IAM password policy created',
        );

        return $passwordPolicy;
    }

    private function assertDefaultStatus(?bool $isDefault, ?string $status): void
    {
        if ($isDefault === true && $status !== null && $status !== 'active') {
            throw new ApiException(
                'Default password policy must be active.',
                422,
                ErrorCode::BUSINESS_RULE_VIOLATION->value
            );
        }
    }
}
