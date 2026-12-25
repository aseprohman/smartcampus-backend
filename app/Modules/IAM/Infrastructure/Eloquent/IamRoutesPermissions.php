<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\IAM\Infrastructure\Eloquent\Builders\RoutePermissionBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['id_iam_routes', 'id_iam_permissions', 'permission_code', 'method', 'uri_pattern', 'route_name', 'module'])]
final class IamRoutesPermissions extends Model
{
    use InteractsWithIntegerKey;

    private static array $columnPresence = [];

    private ?string $legacyMethod = null;

    private ?string $legacyUriPattern = null;

    private ?string $legacyPermissionCode = null;

    protected static function booted(): void
    {
        static::saving(function (self $routePermission): void {
            $routePermission->ensureRouteReference();
        });

        $invalidate = static function (self $routePermission): void {
            if (app()->bound(IamCacheService::class)) {
                app(IamCacheService::class)->invalidateUsersByPermission((string) $routePermission->id_iam_permissions);
                app(IamCacheService::class)->invalidateRoutePermissions();
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected $table = 'iam_routes_permissions';

    protected $appends = [
        'method',
        'uri_pattern',
        'route_name',
        'module',
        'is_protected',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function newEloquentBuilder($query): RoutePermissionBuilder
    {
        return new RoutePermissionBuilder($query);
    }

    public function getPermissionIdAttribute(): mixed
    {
        return $this->getAttribute('id_iam_permissions');
    }

    public function setPermissionIdAttribute(mixed $value): void
    {
        $this->setAttribute('id_iam_permissions', $value);
    }

    public function setPermissionCodeAttribute(mixed $value): void
    {
        $normalized = trim((string) $value);

        if ($this->columnExists('permission_code')) {
            $this->attributes['permission_code'] = $normalized === '' ? null : $normalized;

            return;
        }

        $this->legacyPermissionCode = $normalized === '' ? null : $normalized;
    }

    public function setMethodAttribute(mixed $value): void
    {
        $this->legacyMethod = strtoupper(trim((string) $value));
    }

    public function setUriPatternAttribute(mixed $value): void
    {
        $this->legacyUriPattern = trim((string) $value);
    }

    public function getMethodAttribute(): ?string
    {
        return $this->route?->method;
    }

    public function getUriPatternAttribute(): ?string
    {
        return $this->route?->uri_pattern;
    }

    public function getRouteNameAttribute(): ?string
    {
        return $this->route?->route_name;
    }

    public function getModuleAttribute(): ?string
    {
        return $this->route?->module;
    }

    public function getIsProtectedAttribute(): bool
    {
        return (bool) ($this->route?->is_protected ?? false);
    }

    public function getPermissionCodeAttribute(): ?string
    {
        $routePermissionCode = $this->route?->permissionCode();

        if (is_string($routePermissionCode) && trim($routePermissionCode) !== '') {
            return trim($routePermissionCode);
        }

        $value = $this->getAttributeFromArray('permission_code');

        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        if (is_string($this->legacyPermissionCode) && trim($this->legacyPermissionCode) !== '') {
            return trim($this->legacyPermissionCode);
        }

        return null;
    }

    public function getPermissionNameAttribute(): ?string
    {
        return $this->permission?->name;
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(IamRoutes::class, 'id_iam_routes');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(IamPermissions::class, 'id_iam_permissions');
    }

    public function permissionGroup(): BelongsTo
    {
        return $this->belongsTo(IamPermissions::class, 'id_iam_permissions');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            IamRoles::class,
            'iam_role_route_permissions',
            'id_iam_routes_permissions',
            'id_iam_roles',
            'id',
            'id'
        )->withTimestamps();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            IamUsers::class,
            'iam_user_route_permissions',
            'id_iam_routes_permissions',
            'id_iam_users',
            'id',
            'id'
        )->withPivot(['is_allowed'])
            ->withTimestamps();
    }

    private function ensureRouteReference(): void
    {
        if (! empty($this->attributes['id_iam_routes'])) {
            return;
        }

        $method = strtoupper(trim((string) ($this->legacyMethod ?? $this->route?->method ?? '')));
        $uriPattern = trim((string) ($this->legacyUriPattern ?? $this->route?->uri_pattern ?? ''));
        $permissionCode = $this->resolvedPermissionCodeForRoute();

        if ($method === '' || $uriPattern === '') {
            return;
        }

        $defaults = [];

        foreach ([
            'module' => $this->inferModule(),
            'route_name' => null,
            'is_protected' => true,
            'metadata' => [],
            'permission_code' => $permissionCode !== '' ? $permissionCode : null,
        ] as $column => $value) {
            if (! $this->tableColumnExists('iam_routes', $column)) {
                continue;
            }

            $defaults[$column] = $value;
        }

        $route = IamRoutes::query()->firstOrCreate(
            [
                'method' => $method,
                'uri_pattern' => $uriPattern,
            ],
            $defaults
        );

        if ($permissionCode !== '' && $this->tableColumnExists('iam_routes', 'permission_code') && blank($route->getAttribute('permission_code'))) {
            $route->setAttribute('permission_code', $permissionCode);
            $route->save();
        }

        $this->attributes['id_iam_routes'] = $route->getKey();
        $this->legacyMethod = null;
        $this->legacyUriPattern = null;
    }

    private function inferModule(): string
    {
        $permissionCode = $this->resolvedPermissionCodeForRoute();

        if ($permissionCode !== '') {
            return explode('.', strtolower($permissionCode))[0] ?? 'iam';
        }

        $permission = $this->permission;

        if ($permission instanceof IamPermissions) {
            return (string) ($permission->module ?? 'iam');
        }

        return 'iam';
    }

    private function resolvedPermissionCodeForRoute(): string
    {
        foreach ([
            $this->route?->permissionCode(),
            $this->getAttributeFromArray('permission_code'),
            $this->legacyPermissionCode,
            $this->permission?->code,
            $this->fallbackPermissionCodeFromPermissionId(),
        ] as $candidate) {
            $normalized = trim((string) $candidate);

            if ($normalized !== '') {
                return $normalized;
            }
        }

        return '';
    }

    private function fallbackPermissionCodeFromPermissionId(): ?string
    {
        $permissionId = $this->getAttribute('id_iam_permissions');

        if ($permissionId === null || $permissionId === '') {
            return null;
        }

        $permission = IamPermissions::query()->find($permissionId);

        return $permission instanceof IamPermissions ? $permission->code : null;
    }

    private function columnExists(string $column): bool
    {
        return $this->tableColumnExists($this->getTable(), $column);
    }

    private function tableColumnExists(string $table, string $column): bool
    {
        $key = $table.':'.$column;

        if (array_key_exists($key, self::$columnPresence)) {
            return self::$columnPresence[$key];
        }

        try {
            return self::$columnPresence[$key] = app('db')->connection($this->getConnectionName())
                ->getSchemaBuilder()
                ->hasColumn($table, $column);
        } catch (\Throwable) {
            return self::$columnPresence[$key] = false;
        }
    }
}
