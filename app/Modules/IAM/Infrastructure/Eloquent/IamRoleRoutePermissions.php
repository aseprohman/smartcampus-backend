<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_iam_roles', 'id_iam_routes_permissions'])]
final class IamRoleRoutePermissions extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_role_route_permissions';

    public function role(): BelongsTo
    {
        return $this->belongsTo(IamRoles::class, 'id_iam_roles');
    }

    public function routePermission(): BelongsTo
    {
        return $this->belongsTo(IamRoutesPermissions::class, 'id_iam_routes_permissions');
    }
}
