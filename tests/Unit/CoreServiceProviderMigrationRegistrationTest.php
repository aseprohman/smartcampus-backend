<?php

namespace Tests\Unit;

use App\Core\Application\Commands\SyncSystemFeaturesCommand;
use App\Core\Infrastructure\Providers\CoreServiceProvider;
use ReflectionClass;
use Tests\TestCase;

final class CoreServiceProviderMigrationRegistrationTest extends TestCase
{
    public function test_core_service_provider_registers_sync_command_and_migration_loader(): void
    {
        $reflection = new ReflectionClass(CoreServiceProvider::class);
        $source = file_get_contents($reflection->getFileName());
        $migrationPath = base_path('app/Core/Infrastructure/Database/Migrations/2026_05_29_120000_add_unique_index_to_system_features_table.php');
        $migrationSource = file_get_contents($migrationPath);

        self::assertIsString($source);
        self::assertIsString($migrationSource);
        self::assertStringContainsString("loadMigrationsFrom(__DIR__.'/../Database/Migrations')", $source);
        self::assertStringContainsString(SyncSystemFeaturesCommand::class, $source);
        self::assertStringContainsString('system_features_module_feature_unique', $migrationSource);
        self::assertStringContainsString("['id_system_modules', 'features_folder']", $migrationSource);
    }
}
