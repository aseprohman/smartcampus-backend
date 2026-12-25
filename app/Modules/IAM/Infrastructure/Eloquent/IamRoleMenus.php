<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IamRoleMenus extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_role_menus';

    protected $guarded = [];

    protected static function booted(): void
    {
        $invalidate = static function (self $roleMenu): void {
            if (! app()->bound(IamCacheService::class)) {
                return;
            }

            app(IamCacheService::class)->invalidateMenus();
            app(IamCacheService::class)->invalidateUsersByPermission((string) $roleMenu->id_iam_permissions);
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(IamMenus::class, 'id_iam_menus');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(IamPermissions::class, 'id_iam_permissions');
    }
}
