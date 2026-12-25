<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\Services\WorkspaceMenuPermissionConsistencyService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteIamRolePermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private WorkspaceMenuPermissionConsistencyService $workspaceMenus,
    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): IamRolePermissions
    {
        return $this->transactions->run(function () use ($id, $constraints): IamRolePermissions {
            $query = IamRolePermissions::query()->where('id', trim($id));

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->with(['role', 'permission.routePermissions'])->first();

            if (! $model instanceof IamRolePermissions) {
                throw (new ModelNotFoundException)->setModel(IamRolePermissions::class, [$id]);
            }

            $model->deleteOrFail();
            $retainedPermissionIds = IamRolePermissions::query()
                ->where('id_iam_roles', $model->id_iam_roles)
                ->pluck('id_iam_permissions')
                ->all();
            $this->workspaceMenus->pruneRoleAssignments($model->id_iam_roles, $retainedPermissionIds);

            return $model;
        });
    }
}
