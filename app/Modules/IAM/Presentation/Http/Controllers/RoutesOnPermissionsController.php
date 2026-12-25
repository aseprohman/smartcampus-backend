<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\CreateIamRoutesPermissionsAction;
use App\Modules\IAM\Application\Actions\DeleteIamRoutesPermissionsAction;
use App\Modules\IAM\Application\Queries\GetIamRoutesPermissionsDetailQuery;
use App\Modules\IAM\Application\Queries\GetIamRoutesPermissionsListQuery;
use App\Modules\IAM\Presentation\Http\Requests\IndexRoutesPermissionRequest;
use App\Modules\IAM\Presentation\Http\Requests\StoreRoutesPermissionRequest;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Presentation\Http\Resources\RoutePermissionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RoutesOnPermissionsController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Routes On Permissions.';

    public function index(
        IndexRoutesPermissionRequest $request,
        GetIamRoutesPermissionsListQuery $query
    ): JsonResponse {
        Gate::authorize('viewAny', IamRoutesPermissions::class);

        $paginator = $query->execute($request->toData());

        return $this->paginated($paginator, array_map(
            fn (IamRoutesPermissions $model): array => RoutePermissionResource::make($model)->resolve($request),
            $paginator->items()
        ));
    }

    public function store(
        StoreRoutesPermissionRequest $request,
        CreateIamRoutesPermissionsAction $action
    ): JsonResponse {
        Gate::authorize('create', IamRoutesPermissions::class);

        return $this->created(
            RoutePermissionResource::make(
                $action->execute($request->toData(), $request->header('X-Request-Id'))
            )->resolve($request)
        );
    }

    public function delete(
        string $routesPermissionId,
        GetIamRoutesPermissionsDetailQuery $query,
        DeleteIamRoutesPermissionsAction $action,
        Request $request,
    ): JsonResponse {
        $model = $query->execute($routesPermissionId);

        if (! $model instanceof IamRoutesPermissions) {
            return $this->error('RoutesPermission not found.', 404);
        }

        Gate::authorize('delete', $model);

        return $this->success(
            RoutePermissionResource::make(
                $action->execute((string) $routesPermissionId, $request->header('X-Request-Id'))
            )->resolve($request),
            'RoutesPermission deleted successfully.'
        );
    }
}
