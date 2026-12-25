<?php

namespace Tests\Unit;

use Tests\TestCase;

final class BootstrapProvidersTest extends TestCase
{
    public function test_bootstrap_providers_include_dev_tools_provider_in_local_and_testing(): void
    {
        $localProviders = $this->loadProvidersForEnvironment('local');
        $testingProviders = $this->loadProvidersForEnvironment('testing');

        self::assertContains(\App\Core\Infrastructure\Providers\CoreDevToolsServiceProvider::class, $localProviders);
        self::assertContains(\App\Core\Infrastructure\Providers\CoreDevToolsServiceProvider::class, $testingProviders);
    }

    public function test_bootstrap_providers_exclude_dev_tools_provider_in_production(): void
    {
        $productionProviders = $this->loadProvidersForEnvironment('production');
        $stagingProviders = $this->loadProvidersForEnvironment('staging');

        self::assertContains(\App\Core\Infrastructure\Providers\CoreServiceProvider::class, $productionProviders);
        self::assertNotContains(\App\Core\Infrastructure\Providers\CoreDevToolsServiceProvider::class, $productionProviders);
        self::assertNotContains(\App\Core\Infrastructure\Providers\CoreDevToolsServiceProvider::class, $stagingProviders);
    }

    /**
     * @return array<int, string>
     */
    private function loadProvidersForEnvironment(string $environment): array
    {
        $previousEnv = $_ENV['APP_ENV'] ?? null;
        $previousServerEnv = $_SERVER['APP_ENV'] ?? null;

        $_ENV['APP_ENV'] = $environment;
        $_SERVER['APP_ENV'] = $environment;

        try {
            /** @var array<int, string> $providers */
            $providers = require base_path('bootstrap/providers.php');

            return $providers;
        } finally {
            if ($previousEnv === null) {
                unset($_ENV['APP_ENV']);
            } else {
                $_ENV['APP_ENV'] = $previousEnv;
            }

            if ($previousServerEnv === null) {
                unset($_SERVER['APP_ENV']);
            } else {
                $_SERVER['APP_ENV'] = $previousServerEnv;
            }
        }
    }
}
