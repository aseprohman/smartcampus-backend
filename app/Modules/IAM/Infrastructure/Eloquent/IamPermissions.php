<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use App\Modules\IAM\Infrastructure\Eloquent\Builders\PermissionBuilder;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class IamPermissions extends Model
{
    use InteractsWithIntegerKey;
    use SoftDeletes;

    private static array $columnPresence = [];

    protected $table = 'iam_permissions';

    protected $guarded = [];

    public function newEloquentBuilder($query): PermissionBuilder
    {
        return new PermissionBuilder($query);
    }

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_assignable' => 'boolean',
            'is_generated' => 'boolean',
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

    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('is_system', true);
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_assignable', true);
    }

    public function isSystemRecord(): bool
    {
        return (bool) ($this->is_system ?? false);
    }

    public function isAssignable(): bool
    {
        return (bool) ($this->is_assignable ?? true);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            IamRoles::class,
            'iam_role_permissions',
            'id_iam_permissions',
            'id_iam_roles'
        )->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            IamUsers::class,
            'iam_user_permissions',
            'id_iam_permissions',
            'id_iam_users'
        )->withPivot('is_allowed')->withTimestamps();
    }

    public function systemModule(): BelongsTo
    {
        return $this->belongsTo(SystemModule::class, 'id_system_modules');
    }

    public function systemFeature(): BelongsTo
    {
        return $this->belongsTo(SystemFeature::class, 'id_system_features');
    }

    public function routePermissions(): HasMany
    {
        return $this->hasMany(IamRoutesPermissions::class, 'id_iam_permissions');
    }

    public function roleMenus(): HasMany
    {
        return $this->hasMany(IamRoleMenus::class, 'id_iam_permissions');
    }

    public function scopeGroups(Builder $query): Builder
    {
        return $query->whereHas('routePermissions');
    }

    /**
     * @param  array<int, string>  $activePermissionCodes
     */
    public function scopeVisibleGroups(Builder $query, array $activePermissionCodes): Builder
    {
        if ($activePermissionCodes === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('routePermissions');
    }

    public function routeCodes(): array
    {
        $routePermissions = $this->relationLoaded('routePermissions')
            ? $this->routePermissions
            : $this->routePermissions()->with('route')->get();

        if (! $routePermissions instanceof Collection) {
            return [];
        }

        return $routePermissions
            ->filter(static fn (IamRoutesPermissions $routePermission): bool => $routePermission->route instanceof IamRoutes)
            ->map(static fn (IamRoutesPermissions $routePermission): ?string => $routePermission->route?->permissionCode())
            ->map(static fn (mixed $code): string => Str::lower(trim((string) $code)))
            ->filter(static fn (string $code): bool => $code !== '')
            ->unique()
            ->values()
            ->all();
    }

    public function getCodeAttribute(): ?string
    {
        $legacyCode = trim((string) data_get($this->metadata, 'legacy_code', ''));

        if ($legacyCode !== '') {
            return Str::lower($legacyCode);
        }

        return $this->routeCodes()[0] ?? null;
    }

    public function setCodeAttribute(mixed $value): void
    {
        $normalized = Str::lower(trim((string) $value));
        $metadata = is_array($this->metadata) ? $this->metadata : [];

        if ($normalized === '') {
            unset($metadata['legacy_code']);
            $this->metadata = $metadata === [] ? null : $metadata;

            return;
        }

        $metadata['legacy_code'] = $normalized;
        $this->metadata = $metadata;
    }

    public function setMetadataAttribute(mixed $value): void
    {
        $metadata = is_array($value) ? $value : [];
        $existing = $this->getAttributeValue('metadata');
        $existing = is_array($existing) ? $existing : [];

        foreach (['legacy_code', 'legacy_module', 'legacy_category'] as $key) {
            if (! array_key_exists($key, $metadata) && array_key_exists($key, $existing)) {
                $metadata[$key] = $existing[$key];
            }
        }

        $this->attributes['metadata'] = $metadata === [] ? null : json_encode($metadata);
    }

    public function getModuleAttribute(mixed $value): ?string
    {
        $module = $this->systemModule;

        if ($module instanceof SystemModule && trim((string) $module->module) !== '') {
            return trim((string) $module->module);
        }

        $normalized = trim((string) $value);

        if ($normalized !== '') {
            return $normalized;
        }

        $fallback = trim((string) data_get($this->metadata, 'legacy_module', ''));

        return $fallback === '' ? null : $fallback;
    }

    public function setModuleAttribute(mixed $value): void
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            $this->attributes['id_system_modules'] = null;
            $metadata = is_array($this->metadata) ? $this->metadata : [];
            unset($metadata['legacy_module']);
            $this->metadata = $metadata === [] ? null : $metadata;

            return;
        }

        $module = $this->resolveSystemModule($normalized);

        if ($module instanceof SystemModule) {
            $this->attributes['id_system_modules'] = $module->getKey();
            $metadata = is_array($this->metadata) ? $this->metadata : [];
            unset($metadata['legacy_module']);
            $this->metadata = $metadata === [] ? null : $metadata;

            return;
        }

        $this->attributes['id_system_modules'] = null;
        $metadata = is_array($this->metadata) ? $this->metadata : [];
        $metadata['legacy_module'] = $normalized;
        $this->metadata = $metadata;
    }

    public function getCategoryAttribute(mixed $value): ?string
    {
        $feature = $this->systemFeature;

        if ($feature instanceof SystemFeature && trim((string) $feature->features_folder) !== '') {
            return trim((string) $feature->features_folder);
        }

        $normalized = trim((string) $value);

        if ($normalized !== '') {
            return $normalized;
        }

        $fallback = trim((string) data_get($this->metadata, 'legacy_category', ''));

        return $fallback === '' ? null : $fallback;
    }

    public function setCategoryAttribute(mixed $value): void
    {
        $normalized = trim((string) $value);

        if ($normalized === '') {
            $this->attributes['id_system_features'] = null;
            $metadata = is_array($this->metadata) ? $this->metadata : [];
            unset($metadata['legacy_category']);
            $this->metadata = $metadata === [] ? null : $metadata;

            return;
        }

        $feature = $this->resolveSystemFeature($normalized);

        if ($feature instanceof SystemFeature) {
            $this->attributes['id_system_features'] = $feature->getKey();
            $metadata = is_array($this->metadata) ? $this->metadata : [];
            unset($metadata['legacy_category']);
            $this->metadata = $metadata === [] ? null : $metadata;

            return;
        }

        $this->attributes['id_system_features'] = null;
        $metadata = is_array($this->metadata) ? $this->metadata : [];
        $metadata['legacy_category'] = $normalized;
        $this->metadata = $metadata;
    }

    private function resolveSystemModule(string $value): ?SystemModule
    {
        $normalized = trim($value);

        try {
            $query = SystemModule::query();

            if (is_numeric($normalized)) {
                return $query->find((int) $normalized);
            }

            return $query
                ->get()
                ->first(static fn (SystemModule $module): bool => strcasecmp(trim((string) $module->module), $normalized) === 0
                    || strcasecmp(trim((string) $module->namespace), $normalized) === 0);
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveSystemFeature(string $value): ?SystemFeature
    {
        $normalized = trim($value);

        try {
            $query = SystemFeature::query();

            if (is_numeric($normalized)) {
                return $query->find((int) $normalized);
            }

            return $query
                ->get()
                ->first(static fn (SystemFeature $feature): bool => strcasecmp(trim((string) $feature->features_folder), $normalized) === 0
                    || strcasecmp(trim((string) $feature->namespace), $normalized) === 0);
        } catch (\Throwable) {
            return null;
        }
    }
}
