<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class IamWorkspaceMenu extends Model
{
    use InteractsWithIntegerKey;
    use SoftDeletes;

    protected $table = 'iam_workspace_menus';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'id_iam_workspaces' => 'integer',
            'parent_id' => 'integer',
            'sort_order' => 'integer',
            'required_permission_id' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(IamWorkspace::class, 'id_iam_workspaces');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function requiredPermission(): BelongsTo
    {
        return $this->belongsTo(IamPermissions::class, 'required_permission_id');
    }

    public function roleAssignments(): HasMany
    {
        return $this->hasMany(IamRoleWorkspaceMenu::class, 'id_iam_workspace_menus');
    }
}
