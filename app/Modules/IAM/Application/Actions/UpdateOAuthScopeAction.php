<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdateOAuthScopeData;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\SystemRecordGuardService;
use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;
use Illuminate\Support\Str;

final readonly class UpdateOAuthScopeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamAuditLoggerService $auditLogger,
        private SystemRecordGuardService $systemRecords,
    ) {}

    public function execute(string $oauthScopeId, UpdateOAuthScopeData $data, ?string $actorId = null): IamOauthScopes
    {
        $before = [];

        $oauthScope = $this->transactions->run(function () use ($oauthScopeId, $data, $actorId, &$before): IamOauthScopes {
            /** @var OAuthScope $oauthScope */
            $oauthScope = IamOauthScopes::query()->findOrFail($oauthScopeId);
            $this->systemRecords->assertCanUpdate($oauthScope, 'oauth_scope');
            $before = $oauthScope->toArray();

            if ($data->code !== null) {
                $oauthScope->code = Str::lower(trim($data->code));
            }
            if ($data->name !== null) {
                $oauthScope->name = trim($data->name);
            }
            if ($data->description !== null) {
                $oauthScope->description = $data->description;
            }
            if ($data->status !== null) {
                $oauthScope->status = $data->status;
            }
            if ($data->isDefault !== null) {
                $oauthScope->is_default = $data->isDefault;
            }
            if ($data->metadata !== null) {
                $oauthScope->metadata = $data->metadata;
            }

            $oauthScope->updated_by = $actorId;
            $oauthScope->saveOrFail();

            return $oauthScope->refresh();
        });

        $this->writeAudit('iam.oauth_scope.updated', $oauthScope, $before, $actorId, 'IAM OAuth scope updated');

        return $oauthScope;
    }

    private function writeAudit(string $action, IamOauthScopes $oauthScope, ?array $before, ?string $actorId, string $summary): void
    {
        $this->auditLogger->log(
            action: $action,
            actorId: $actorId,
            entityType: 'iam_oauth_scope',
            entityId: (string) $oauthScope->getKey(),
            before: $before,
            after: $oauthScope->toArray(),
            metadata: [
                'code' => $oauthScope->code,
                'status' => $oauthScope->status,
                'is_default' => $oauthScope->is_default,
            ],
            summary: $summary,
        );
    }
}
