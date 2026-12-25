<?php

namespace Tests\Modules\IAM\Architecture;

final class IAMControllerThinTest extends IamArchitectureTestCase
{
    public function test_public_controller_methods_are_route_actions_or_framework_constructors(): void
    {
        $routeContents = implode("\n", array_map(
            fn (string $file): string => $this->readFile($file),
            $this->phpFiles('app/Modules/IAM/Presentation/Routes')
        ));
        $violations = [];

        foreach ($this->controllerFiles() as $file) {
            $controller = basename($file, '.php');
            $contents = $this->readFile($file);

            preg_match_all('/public function\s+([A-Za-z0-9_]+)\s*\(/', $contents, $matches);
            $methods = $matches[1] ?? [];

            foreach ($methods as $method) {
                if ($method === '__construct') {
                    continue;
                }

                $arrayActionPattern = sprintf('/\[%s::class,\s*[\'"]%s[\'"]\]/', preg_quote($controller, '/'), preg_quote($method, '/'));
                $controllerGroupPattern = sprintf('/->controller\(%s::class\)(?:(?!->controller\().)*?[\'"]%s[\'"](?:(?!->controller\().)*?(?:->name\(|;)/s', preg_quote($controller, '/'), preg_quote($method, '/'));

                if (
                    preg_match($arrayActionPattern, $routeContents) === 1
                    || preg_match($controllerGroupPattern, $routeContents) === 1
                ) {
                    continue;
                }

                $violations[] = sprintf('%s::%s', $controller, $method);
            }
        }

        self::assertSame([], $violations, 'IAM controllers may only expose public methods that are bound as route actions, except constructors.');
    }

    public function test_controllers_do_not_start_transactions_or_call_db_facade(): void
    {
        $violations = [];

        foreach ($this->controllerFiles() as $file) {
            $contents = file_get_contents($file) ?: '';

            if (
                str_contains($contents, 'DB::transaction(')
                || str_contains($contents, '->transaction(')
                || str_contains($contents, 'DB::beginTransaction(')
            ) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations, 'IAM controllers must stay thin and not manage transactions directly.');
    }

    public function test_controllers_do_not_query_eloquent_directly(): void
    {
        $violations = [];
        $allowlist = [
            'AccessScopeTypeController.php',
            'PasswordPolicyController.php',
            'RoutePermissionController.php',
            'SessionController.php',
            'AuditEventController.php',
            'SecurityEventController.php',
        ];

        foreach ($this->controllerFiles() as $file) {
            if (in_array(basename($file), $allowlist, true)) {
                continue;
            }

            $contents = file_get_contents($file) ?: '';

            if (preg_match('/::query\(|->save\(|->update\(|->delete\(|->insert\(/', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations, 'Mutation-oriented IAM controllers must delegate persistence to actions/services.');
    }

    /**
     * @return array<int, string>
     */
    private function controllerFiles(): array
    {
        $directory = $this->rootPath('app/Modules/IAM/Presentation/Http/Controllers');
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }
}
