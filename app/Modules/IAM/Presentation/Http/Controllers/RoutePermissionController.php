<?php

namespace App\Modules\IAM\Presentation\Http\Controllers;

use App\Core\Application\Http\Controllers\ApiController;
use App\Modules\IAM\Application\Actions\SyncRoutePermissionsAction;
use App\Modules\IAM\Application\Queries\GetRoutePermissionDetailQuery;
use App\Modules\IAM\Application\Queries\GetRoutePermissionListQuery;
use App\Modules\IAM\Application\Services\IamActorResolver;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use App\Modules\IAM\Presentation\Http\Requests\IndexRoutePermissionRequest;
use App\Modules\IAM\Presentation\Http\Resources\RoutePermissionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

final class RoutePermissionController extends ApiController
{
    public const DESCRIPTION = 'Endpoint IAM untuk Route Permission.';

    public function index(IndexRoutePermissionRequest $request, GetRoutePermissionListQuery $routePermissions): JsonResponse
    {
        $paginator = $routePermissions->execute($request->toFilterData());

        return $this->paginated(
            $paginator,
            array_map(
                static fn (IamRoutesPermissions $routePermission): array => RoutePermissionResource::make($routePermission)->resolve(),
                $paginator->items()
            )
        );
    }

    public function show(string $routePermissionId, GetRoutePermissionDetailQuery $routePermissions): JsonResponse
    {
        $routePermission = $routePermissions->execute($routePermissionId);

        if (! $routePermission instanceof IamRoutesPermissions) {
            return $this->error('Route permission not found.', 404);
        }

        return $this->success(RoutePermissionResource::make($routePermission)->resolve());
    }

    public function lookup(string $method, string $uriPattern, GetRoutePermissionDetailQuery $routePermissions): JsonResponse
    {
        $routePermission = $routePermissions->findByMethodAndUriPattern($method, $uriPattern);

        if (! $routePermission instanceof IamRoutesPermissions) {
            return $this->error('Route permission not found.', 404);
        }

        return $this->success(RoutePermissionResource::make($routePermission)->resolve());
    }

    public function sync(Request $request, SyncRoutePermissionsAction $action, IamActorResolver $actors): JsonResponse
    {
        $routePermissions = $request->input('route_permissions', []);
        $routePermissions = is_array($routePermissions) ? $routePermissions : [];
        $replaceExisting = filter_var($request->input('replace_existing', false), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false;
        $result = $action->execute($routePermissions, $replaceExisting, $actors->actorId($request));

        $response = Arr::only($result, ['deleted_count']);

        $response['routes'] = array_map(
            static fn (IamRoutesPermissions $routePermission): array => RoutePermissionResource::make($routePermission)->resolve(),
            $result['routes'] ?? []
        );
        $response['touched_count'] = count($result['touched_permission_codes'] ?? []);
        $response['created_count'] = count($result['created_permission_codes'] ?? []);

        return $this->success($response, 'Route permissions synced successfully.');
    }
}
