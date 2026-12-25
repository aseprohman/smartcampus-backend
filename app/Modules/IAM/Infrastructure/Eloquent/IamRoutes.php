<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Modules\IAM\Application\Services\IamCacheService;
use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Routing\Router;
use Throwable;

final class IamRoutes extends Model
{
    use InteractsWithIntegerKey;

    private static array $columnPresence = [];

    protected $table = 'iam_routes';

    protected $guarded = [];

    protected static function booted(): void
    {
        $invalidate = static function (self $route): void {
            if (! app()->bound(IamCacheService::class)) {
                return;
            }

            $cache = app(IamCacheService::class);

            foreach ($route->routePermissions()->pluck('id_iam_permissions')->all() as $permissionId) {
                $cache->invalidateUsersByPermission((string) $permissionId);
            }

            $cache->invalidateRoutePermissions();
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    protected function casts(): array
    {
        return [
            'module' => 'string',
            'route_name' => 'string',
            'is_protected' => 'boolean',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    protected $appends = [
        'label',
    ];

    public function routePermissions(): HasMany
    {
        return $this->hasMany(IamRoutesPermissions::class, 'id_iam_routes');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            IamPermissions::class,
            'iam_routes_permissions',
            'id_iam_routes',
            'id_iam_permissions'
        )->withTimestamps();
    }

    public function getRouteNameAttribute(): ?string
    {
        $value = $this->getAttributeFromArray('route_name');
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        return $this->resolveRouteMetadata('name');
    }

    public function getModuleAttribute(): ?string
    {
        $value = $this->getAttributeFromArray('module');
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        $permissionCode = $this->permissionCode();

        if ($permissionCode === null) {
            return null;
        }

        $segments = array_values(array_filter(explode('.', $permissionCode), static fn (string $segment): bool => trim($segment) !== ''));

        return $segments[0] ?? null;
    }

    public function getIsProtectedAttribute(): bool
    {
        $value = $this->getAttributeFromArray('is_protected');
        if ($value !== null) {
            return (bool) $value;
        }

        if ($this->relationLoaded('routePermissions')) {
            return $this->routePermissions->isNotEmpty();
        }

        return $this->routePermissions()->exists();
    }

    public function getLabelAttribute(): ?string
    {
        $permissionCode = trim((string) $this->permission_code);

        return $permissionCode === '' ? null : $permissionCode;
    }

    public function setModuleAttribute(mixed $value): void
    {
        if ($this->columnExists('module')) {
            $this->attributes['module'] = trim((string) $value) ?: null;
        }
    }

    public function setRouteNameAttribute(mixed $value): void
    {
        if ($this->columnExists('route_name')) {
            $this->attributes['route_name'] = trim((string) $value) ?: null;
        }
    }

    public function setIsProtectedAttribute(mixed $value): void
    {
        if ($this->columnExists('is_protected')) {
            $this->attributes['is_protected'] = (bool) $value;
        }
    }

    public function permissionCodes(): array
    {
        $storedPermissionCode = strtolower(trim((string) ($this->getAttributeFromArray('permission_code') ?? '')));

        if ($storedPermissionCode !== '') {
            return [$storedPermissionCode];
        }

        $codes = [];
        $method = strtoupper(trim((string) $this->method));
        $uriPattern = trim((string) $this->uri_pattern);

        if ($method === '' || $uriPattern === '') {
            return [];
        }

        foreach ($this->routePermissionCodes($method, $uriPattern) as $code) {
            $code = strtolower(trim((string) $code));

            if ($code !== '') {
                $codes[] = $code;
            }
        }

        return array_values(array_unique($codes));
    }

    public function permissionCode(): ?string
    {
        return $this->permissionCodes()[0] ?? null;
    }

    /**
     * @return array<int, string>
     */
    private function routePermissionCodes(string $method, string $uriPattern): array
    {
        static $cache = [];
        $cacheKey = $method.':'.$uriPattern;

        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        $codes = [];

        try {
            /** @var Router $router */
            $router = app(Router::class);

            foreach ($router->getRoutes() as $route) {
                if (! $route instanceof LaravelRoute) {
                    continue;
                }

                if (! in_array($method, array_map('strtoupper', $route->methods()), true)) {
                    continue;
                }

                if (trim((string) $route->uri()) !== $uriPattern) {
                    continue;
                }

                $codes = array_values(array_filter(array_map(
                    static fn (string $middleware): ?string => str_starts_with($middleware, 'permission:')
                        ? strtolower(trim(substr($middleware, strlen('permission:'))))
                        : null,
                    $route->gatherMiddleware()
                ), static fn (?string $value): bool => is_string($value) && $value !== ''));

                if ($codes !== []) {
                    break;
                }
            }
        } catch (Throwable) {
            $codes = [];
        }

        return $cache[$cacheKey] = $codes;
    }

    private function resolveRouteMetadata(string $key): ?string
    {
        $method = strtoupper(trim((string) $this->method));
        $uriPattern = trim((string) $this->uri_pattern);

        if ($method === '' || $uriPattern === '') {
            return null;
        }

        try {
            /** @var Router $router */
            $router = app(Router::class);

            foreach ($router->getRoutes() as $route) {
                if (! $route instanceof LaravelRoute) {
                    continue;
                }

                if (! in_array($method, array_map('strtoupper', $route->methods()), true)) {
                    continue;
                }

                if (trim((string) $route->uri()) !== $uriPattern) {
                    continue;
                }

                return match ($key) {
                    'name' => $route->getName() !== null ? trim((string) $route->getName()) : null,
                    default => null,
                };
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function columnExists(string $column): bool
    {
        $key = $this->getTable().':'.$column;

        if (array_key_exists($key, self::$columnPresence)) {
            return self::$columnPresence[$key];
        }

        try {
            return self::$columnPresence[$key] = app('db')->connection($this->getConnectionName())
                ->getSchemaBuilder()
                ->hasColumn($this->getTable(), $column);
        } catch (Throwable) {
            return self::$columnPresence[$key] = false;
        }
    }
}
