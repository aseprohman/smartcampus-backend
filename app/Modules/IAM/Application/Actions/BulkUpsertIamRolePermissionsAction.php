<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\BulkUpsertRolePermissionItemData;
use App\Modules\IAM\Application\Services\IamRolePermissionsMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use Illuminate\Database\Eloquent\Collection;

final readonly class BulkUpsertIamRolePermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRolePermissionsMutationService $service,
    ) {}

    /**
     * @param array<int, BulkUpsertRolePermissionItemData> $items
     */
    public function execute(array $items, ?string $actorId = null): Collection
    {
        return $this->transactions->run(function () use ($items): Collection {
            $records = new Collection();

            foreach ($items as $item) {
                $roleId = $item->attributes['id_iam_roles'] ?? null;
                $permissionId = $item->attributes['id_iam_permissions'] ?? null;

                $model = IamRolePermissions::query()
                    ->where('id_iam_roles', $roleId)
                    ->where('id_iam_permissions', $permissionId)
                    ->first();

                if (! $model instanceof IamRolePermissions) {
                    $model = $this->service->makeFilled($item->attributes);
                } else {
                    $this->service->fill($model, $item->attributes);
                }

                $model->saveOrFail();
                $records->push($model->refresh()->loadMissing(['role', 'permission.systemModule', 'permission.systemFeature', 'permission.routePermissions']));
            }

            return $records;
        });
    }
}
