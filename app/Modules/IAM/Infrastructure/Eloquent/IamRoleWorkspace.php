<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class IamRoleWorkspace extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_role_workspaces';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'id_iam_roles' => 'integer',
            'id_iam_workspaces' => 'integer',
            'default_menu_id' => 'integer',
            'is_active' => 'boolean',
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

    public function defaultMenu(): BelongsTo
    {
        return $this->belongsTo(IamWorkspaceMenu::class, 'default_menu_id');
    }

    public function menuAssignments(): HasMany
    {
        return $this->hasMany(IamRoleWorkspaceMenu::class, 'id_iam_roles', 'id_iam_roles')
            ->whereColumn('iam_role_workspace_menus.id_iam_workspaces', 'iam_role_workspaces.id_iam_workspaces');
    }
}
