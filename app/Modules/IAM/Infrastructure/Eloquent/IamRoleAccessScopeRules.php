<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['id_iam_roles', 'id_iam_access_scope_types'])]
class IamRoleAccessScopeRules extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_role_access_scope_rules';

    public function role(): BelongsTo
    {
        return $this->belongsTo(IamRoles::class, 'id_iam_roles');
    }

    public function accessScopeType(): BelongsTo
    {
        return $this->belongsTo(IamAccessScopeTypes::class, 'id_iam_access_scope_types');
    }
}
