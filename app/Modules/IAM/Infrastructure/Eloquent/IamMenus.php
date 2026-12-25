<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\IAM\Application\Services\IamCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class IamMenus extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_menus';

    protected $guarded = [];

    protected static function booted(): void
    {
        $invalidate = static function (): void {
            if (! app()->bound(IamCacheService::class)) {
                return;
            }

            app(IamCacheService::class)->invalidateMenus();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'url_path' => 'integer',
            'parent' => 'integer',
            'order' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function parentMenu(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent');
    }

    public function roleMenus(): HasMany
    {
        return $this->hasMany(IamRoleMenus::class, 'id_iam_menus');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }
}
