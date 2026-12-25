<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdateRolePermissionData;
use App\Modules\IAM\Application\Services\IamRolePermissionsMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateIamRolePermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRolePermissionsMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateRolePermissionData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [],
    ): IamRolePermissions {
        return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): IamRolePermissions {
            $query = IamRolePermissions::query()->where('id', trim($id));

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof IamRolePermissions) {
                throw (new ModelNotFoundException())->setModel(IamRolePermissions::class, [$id]);
            }

            $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));
            $model->saveOrFail();

            return $model->refresh()->loadMissing(['role', 'permission.routePermissions']);
        });
    }
}
