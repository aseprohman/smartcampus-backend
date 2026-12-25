<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\BulkUpsertIamRolePermissionsAction;
use App\Modules\IAM\Application\Actions\CreateIamRolePermissionsAction;
use App\Modules\IAM\Application\Actions\DeleteIamRolePermissionsAction;
use App\Modules\IAM\Application\Actions\UpdateIamRolePermissionsAction;
use App\Modules\IAM\Application\Queries\GetIamRolePermissionsDetailQuery;
use App\Modules\IAM\Application\Queries\GetIamRolePermissionsListQuery;
use App\Modules\IAM\Infrastructure\Eloquent\IamRolePermissions;
use App\Modules\IAM\Presentation\Http\Requests\IndexRolePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\BulkUpsertRolePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreRolePermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\UpdateRolePermissionRequest;
use App\Modules\IAM\Presentation\Http\Resources\RolePermissionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RolePermissionsController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk CRUD Role Permission.';

    public function index(
        IndexRolePermissionRequest $request,
        GetIamRolePermissionsListQuery $query,
    ): JsonResponse {
        Gate::authorize('viewAny', IamRolePermissions::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (IamRolePermissions $model): array => RolePermissionResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function show(
        string $rolePermissionId,
        GetIamRolePermissionsDetailQuery $query,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($rolePermissionId);

        if (! $model instanceof IamRolePermissions) {
            return $this->error('RolePermission not found.', 404);
        }

        Gate::authorize('view', $model);

        return $this->success(RolePermissionResource::make($model)->resolve($request));
    }

    public function store(
        StoreRolePermissionRequest $request,
        CreateIamRolePermissionsAction $action,
    ): JsonResponse {
        Gate::authorize('create', IamRolePermissions::class);

        return $this->created(
            RolePermissionResource::make(
                $action->execute($request->toData(), $request->header('X-Request-Id'))
            )->resolve($request)
        );
    }

    public function bulk(
        BulkUpsertRolePermissionRequest $request,
        BulkUpsertIamRolePermissionsAction $action,
    ): JsonResponse {
        Gate::authorize('create', IamRolePermissions::class);

        $records = $action->execute($request->toData(), $request->header('X-Request-Id'));

        return $this->success(
            array_map(
                fn (IamRolePermissions $model): array => RolePermissionResource::make($model)->resolve($request),
                $records->all()
            ),
            'RolePermissions bulk saved successfully.'
        );
    }

    public function update(
        string $rolePermissionId,
        UpdateRolePermissionRequest $request,
        GetIamRolePermissionsDetailQuery $query,
        UpdateIamRolePermissionsAction $action,
    ): JsonResponse {
        $model = $query->execute($rolePermissionId);

        if (! $model instanceof IamRolePermissions) {
            return $this->error('RolePermission not found.', 404);
        }

        Gate::authorize('update', $model);

        return $this->success(
            RolePermissionResource::make(
                $action->execute(
                    $rolePermissionId,
                    $request->toData(),
                    $request->header('X-Request-Id')
                )
            )->resolve($request),
            'RolePermission updated successfully.'
        );
    }

    public function destroy(
        string $rolePermissionId,
        GetIamRolePermissionsDetailQuery $query,
        DeleteIamRolePermissionsAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($rolePermissionId);

        if (! $model instanceof IamRolePermissions) {
            return $this->error('RolePermission not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            RolePermissionResource::make(
                $action->execute($rolePermissionId, $request->header('X-Request-Id'))
            )->resolve($request),
            'RolePermission deleted successfully.'
        );
    }
}
