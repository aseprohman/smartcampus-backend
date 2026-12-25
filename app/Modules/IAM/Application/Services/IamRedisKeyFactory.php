<?php

namespace App\Modules\IAM\Application\Services;

final class IamRedisKeyFactory
{
    private const ENVIRONMENT_MAP = [
        'local' => 'local',
        'development' => 'dev',
        'staging' => 'stg',
        'production' => 'prod',
        'testing' => 'test',
    ];

    /**
     * @return array<string, string>
     */
    public function cacheKeyPatterns(): array
    {
        return [
            'login_snapshot' => 'iam:login:{uid}',
            'route_catalog' => 'iam:routes:catalog',
            'sso_state' => '{env}-iam-sso-state-{state}',
            'login_rate_limit' => '{env}-iam-rate-login-{identifier_hash}-{ip_hash}',
            'command_lock' => '{env}-iam-lock-cmd-{command_slug}',
            'job_idempotency' => '{env}-iam-idem-{job_name}-{correlation_id}-{context_hash}',
        ];
    }

    public function userLoginSnapshotKey(string $uid): string
    {
        return 'iam:login:'.$this->sanitizeSegment($uid);
    }

    public function environmentCode(): string
    {
        $override = strtolower(trim((string) config('iam.cache.prefix_env', '')));

        if ($override !== '') {
            return $this->sanitizeSegment($override);
        }

        $environment = strtolower(trim((string) config('app.env', 'production')));

        return self::ENVIRONMENT_MAP[$environment] ?? $this->sanitizeSegment($environment);
    }

    public function authorizationSummaryKey(
        string $userId,
        string $userVersion,
        string $menuVersion,
    ): string {
        return $this->build('authz', 'sum-'.$this->hashPayload([
            'user' => trim($userId),
            'user_version' => trim($userVersion),
            'menu_version' => trim($menuVersion),
        ]));
    }

    public function routeCatalogKey(): string
    {
        return 'iam:routes:catalog';
    }

    public function ssoStateKey(string $state): string
    {
        return $this->build('sso', 'state-'.$this->sanitizeSegment($state));
    }

    public function userVersionKey(string $userId): string
    {
        return $this->build('perm', 'ver-user-'.$this->sanitizeSegment($userId));
    }

    public function roleVersionKey(string $roleId): string
    {
        return $this->build('perm', 'ver-role-'.$this->sanitizeSegment($roleId));
    }

    public function permissionVersionKey(string $permissionCode): string
    {
        return $this->build('perm', 'ver-code-'.$this->sanitizeSegment(strtolower(trim($permissionCode))));
    }

    public function menuVersionKey(): string
    {
        return $this->build('menu', 'ver-all');
    }

    public function routeVersionKey(?string $routeKey = null): string
    {
        if ($routeKey === null || trim($routeKey) === '' || trim($routeKey) === '*') {
            return $this->build('route', 'ver-all');
        }

        return $this->build('route', 'ver-'.$this->hashPayload(trim($routeKey)));
    }

    public function routePermissionVersionKey(string $permissionCode): string
    {
        $permissionCode = strtolower(trim($permissionCode));

        if ($permissionCode === '' || $permissionCode === '*') {
            return $this->build('route', 'perm-ver-all');
        }

        return $this->build('route', 'perm-ver-'.$this->sanitizeSegment($permissionCode));
    }

    public function scopeTypeVersionKey(string $scopeTypeId): string
    {
        return $this->build('perm', 'ver-scope-'.$this->sanitizeSegment($scopeTypeId));
    }

    public function loginRateLimitKey(string $identifier, ?string $ipAddress = null): string
    {
        return $this->build('rate', sprintf(
            'login-%s-%s',
            $this->hashPayload(strtolower(trim($identifier))),
            $this->hashPayload(trim((string) $ipAddress))
        ));
    }

    public function commandLockKey(string $commandSlug): string
    {
        return $this->build('lock', 'cmd-'.$this->sanitizeSegment(strtolower(trim($commandSlug))));
    }

    public function jobIdempotency(string $jobName, string $correlationId, array $context = []): string
    {
        return $this->build('idem', sprintf(
            '%s-%s-%s',
            $this->sanitizeSegment(strtolower(trim($jobName))),
            $this->sanitizeSegment($correlationId),
            $this->hashPayload($context)
        ));
    }

    private function build(string $area, string $name): string
    {
        return sprintf(
            '%s-iam-%s-%s',
            $this->environmentCode(),
            $this->sanitizeSegment($area),
            $name,
        );
    }

    private function sanitizeSegment(string $value): string
    {
        $value = trim($value);

        if ($value === '') {
            return 'empty';
        }

        return preg_replace('/[^A-Za-z0-9_.:-]/', '_', $value) ?? 'segment';
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, string>
     */
    private function normalizeStringList(array $values): array
    {
        $normalized = array_values(array_filter(
            array_map(static fn (mixed $value): string => trim((string) $value), $values),
            static fn (string $value): bool => $value !== ''
        ));

        sort($normalized);

        return $normalized;
    }

    private function hashPayload(mixed $payload): string
    {
        return hash(
            'sha256',
            json_encode($this->normalizeContext($payload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: ''
        );
    }

    private function normalizeContext(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $this->normalizeScalar($value);
        }

        $normalized = [];

        if (array_is_list($value)) {
            foreach ($value as $item) {
                $normalized[] = $this->normalizeContext($item);
            }

            return $normalized;
        }

        ksort($value);

        foreach ($value as $key => $item) {
            $normalized[(string) $key] = $this->normalizeContext($item);
        }

        return $normalized;
    }

    private function normalizeScalar(mixed $value): mixed
    {
        if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
            return $value;
        }

        if (is_string($value)) {
            return trim($value);
        }

        return (string) $value;
    }
}
