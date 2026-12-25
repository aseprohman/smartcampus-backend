<?php

namespace Tests\Modules\IAM\Architecture;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

final class IamControllerArchitectureTest extends TestCase
{
    public function test_forbidden_helper_methods_do_not_exist_in_iam_controllers(): void
    {
        $forbiddenMethods = [
            'actor',
            'actorId',
            'context',
            'logoutContext',
            'callbackContext',
            'resolveUser',
            'resolveRole',
            'resolvePermission',
            'resolvePasswordPolicy',
            'resolveAccessScopeType',
            'resolveOAuthScope',
            'findClient',
            'findProvider',
            'replace',
            'page',
            'perPage',
        ];

        $violations = [];

        foreach ($this->controllerFiles() as $file) {
            $contents = file_get_contents($file) ?: '';

            foreach ($forbiddenMethods as $method) {
                if (preg_match(sprintf('/function\s+%s\s*\(/', preg_quote($method, '/')), $contents) !== 1) {
                    continue;
                }

                $violations[] = sprintf('%s::%s', basename($file, '.php'), $method);
            }
        }

        self::assertSame([], $violations, 'IAM controllers must not contain extracted helper methods.');
    }

    public function test_public_controller_methods_are_backed_by_iam_routes(): void
    {
        $routeActions = $this->iamControllerActions();
        $violations = [];

        foreach ($this->controllerFiles() as $file) {
            $controllerClass = $this->controllerClass($file);
            $contents = file_get_contents($file) ?: '';

            preg_match_all('/public function\s+([A-Za-z0-9_]+)\s*\(/', $contents, $matches);
            $methods = $matches[1] ?? [];

            foreach ($methods as $method) {
                if ($method === '__construct') {
                    continue;
                }

                if (in_array(sprintf('%s@%s', $controllerClass, $method), $routeActions, true)) {
                    continue;
                }

                $violations[] = sprintf('%s::%s', basename($file, '.php'), $method);
            }
        }

        self::assertSame([], $violations, 'IAM controller public methods must be backed by registered IAM routes.');
    }

    /**
     * @return array<int, string>
     */
    private function controllerFiles(): array
    {
        $directory = base_path('app/Modules/IAM/Presentation/Http/Controllers');
        if (! is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if (! $file instanceof SplFileInfo || ! $file->isFile()) {
                continue;
            }

            if (! str_ends_with($file->getFilename(), 'Controller.php')) {
                continue;
            }

            $files[] = $file->getPathname();
        }

        sort($files);

        return $files;
    }

    private function controllerClass(string $file): string
    {
        $relativePath = str_replace(base_path('app/Modules/IAM/Presentation/Http/Controllers').DIRECTORY_SEPARATOR, '', $file);
        $relativeClass = str_replace(
            [DIRECTORY_SEPARATOR, '.php'],
            ['\\', ''],
            $relativePath
        );

        return 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\'.$relativeClass;
    }

    /**
     * @return array<int, string>
     */
    private function iamControllerActions(): array
    {
        $actions = [];

        foreach (RouteFacade::getRoutes() as $route) {
            if (! $route instanceof Route) {
                continue;
            }

            $action = $route->getActionName();
            $name = (string) $route->getName();

            if ($action === 'Closure' || ! str_starts_with($name, 'iam.')) {
                continue;
            }

            if (! str_starts_with($action, 'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\')) {
                continue;
            }

            $actions[] = $action;
        }

        sort($actions);

        return array_values(array_unique($actions));
    }
}
