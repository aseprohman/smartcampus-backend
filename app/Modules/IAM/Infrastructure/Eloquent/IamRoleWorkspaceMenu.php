<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IamRoleWorkspaceMenu extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_role_workspace_menus';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'id_iam_roles' => 'integer',
            'id_iam_workspaces' => 'integer',
            'id_iam_workspace_menus' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(IamRoles::class, 'id_iam_roles');
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(IamWorkspace::class, 'id_iam_workspaces');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(IamWorkspaceMenu::class, 'id_iam_workspace_menus');
    }
}
