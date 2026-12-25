<?php

namespace Tests\Modules\IAM\Architecture;

final class IAMRoutePermissionArchitectureTest extends IamArchitectureTestCase
{
    public function test_permission_routes_use_integer_route_constraints(): void
    {
        $permissionsRoutes = $this->readFile($this->rootPath('app/Modules/IAM/Presentation/Routes/permissions.php'));
        $routePermissionsRoutes = $this->readFile($this->rootPath('app/Modules/IAM/Presentation/Routes/route-permissions.php'));

        self::assertStringContainsString("whereNumber('permissionId')", $permissionsRoutes);
        self::assertStringContainsString("whereNumber('routePermissionId')", $routePermissionsRoutes);
        self::assertStringNotContainsString("whereUuid('permissionId')", $permissionsRoutes);
        self::assertStringNotContainsString("whereUuid('routePermissionId')", $routePermissionsRoutes);
    }

    public function test_permission_http_contract_no_longer_exposes_legacy_code_fields(): void
    {
        $this->assertFilesDoNotContainPatterns(
            [
                $this->rootPath('app/Modules/IAM/Presentation/Http/Resources/PermissionResource.php'),
                $this->rootPath('app/Modules/IAM/Presentation/Http/Resources/RoutePermissionResource.php'),
                $this->rootPath('app/Modules/IAM/Presentation/Http/Requests/StorePermissionRequest.php'),
                $this->rootPath('app/Modules/IAM/Presentation/Http/Requests/UpdatePermissionRequest.php'),
                $this->rootPath('app/Modules/IAM/Presentation/Http/Requests/IndexRoutePermissionRequest.php'),
            ],
            [
                'permission_group_id' => '/permission_group_id/',
                'permission_group_code' => '/permission_group_code/',
                'permission_resource_code_field' => '/\'code\' => \$this->resource->code/',
                'permission_code_rule' => '/\'code\' => \[\'prohibited\'\]/',
            ],
            'IAM permission HTTP presentation files must not expose legacy permission code contract fields.'
        );
    }

    public function test_mutable_protected_routes_require_permission_middleware(): void
    {
        $violations = [];

        foreach ($this->protectedRouteFiles() as $file) {
            $contents = $this->readFile($file);
            preg_match_all('/Route::(?:post|put|delete)\(.*?;/s', $contents, $matches);
            $mutations = $matches[0] ?? [];

            foreach ($mutations as $routeDefinition) {
                if (str_contains($routeDefinition, "->middleware('permission:")) {
                    continue;
                }

                $violations[] = sprintf(
                    '%s: %s',
                    basename($file),
                    trim(preg_replace('/\s+/', ' ', $routeDefinition) ?? $routeDefinition)
                );
            }
        }

        self::assertSame([], $violations, 'Protected IAM mutation routes must declare explicit permission middleware.');
    }

    public function test_controllers_do_not_call_audit_or_security_logging_directly(): void
    {
        $patterns = [
            'audit-log' => '/->logAuditEvent\(/',
            'security-log' => '/->logSecurityEvent\(/',
            'mutation-audit' => '/->recordMutation\(/',
        ];

        $this->assertFilesDoNotContainPatterns(
            $this->phpFiles('app/Modules/IAM/Presentation/Http/Controllers'),
            $patterns,
            'IAM controllers must not build audit or security payloads directly.'
        );
    }

    /**
     * @return array<int, string>
     */
    private function protectedRouteFiles(): array
    {
        return array_values(array_filter(
            $this->phpFiles('app/Modules/IAM/Presentation/Routes'),
            static fn (string $file): bool => ! in_array(basename($file), [
                'public.php',
                'web.php',
                'web-auth.php',
                'web-monitoring.php',
            ], true)
        ));
    }
}
