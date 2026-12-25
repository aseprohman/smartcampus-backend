<?php

namespace App\Core\Application\Support\Scaffolding;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ScaffoldRoutePermissionCleaner
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function clean(string $module, array $metadata, CrudScaffoldResetOptions $options, CrudScaffoldResetResult $result): void
    {
        $permissionPrefix = Str::lower($module).'.'.Str::lower((string) $metadata['permission_slug']);
        $resultKey = 'db:iam_route_permissions:'.$permissionPrefix.'.*';

        if ($options->dryRun) {
            $result->addPlanned($resultKey);

            return;
        }

        $query = IamRoutesPermissions::query();

        if (Schema::hasColumn('iam_routes_permissions', 'permission_code')) {
            $query->where('permission_code', 'like', $permissionPrefix.'.%');
        } else {
            $query->whereHas('route', static function ($routeQuery) use ($permissionPrefix): void {
                $routeQuery->where('permission_code', 'like', $permissionPrefix.'.%');
            });
        }

        $deletedCount = (clone $query)->count();

        if ($deletedCount === 0) {
            $result->addSkipped($resultKey);

            return;
        }

        $query->delete();
        $result->addUpdated($resultKey);

        if (class_exists(IamCacheService::class)) {
            app(IamCacheService::class)->invalidateRoutePermissions();
        }
    }
}
