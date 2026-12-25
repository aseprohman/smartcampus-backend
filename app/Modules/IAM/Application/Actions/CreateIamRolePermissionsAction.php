<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateRolePermissionData;
use App\Modules\IAM\Application\Services\IamRolePermissionsMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;

final readonly class CreateIamRolePermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRolePermissionsMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateRolePermissionData $data, ?string $actorId = null, array $forcedAttributes = []): IamRolePermissions
    {
        return $this->transactions->run(function () use ($data, $forcedAttributes): IamRolePermissions {
            $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));
            $model->saveOrFail();

            return $model->refresh()->loadMissing(['role', 'permission.routePermissions']);
        });
    }
}
