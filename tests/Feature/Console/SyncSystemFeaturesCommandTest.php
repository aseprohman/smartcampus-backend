<?php

namespace Tests\Feature\Console;

use App\Core\Infrastructure\Eloquent\SystemFeature;
use App\Core\Infrastructure\Eloquent\SystemModule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

final class SyncSystemFeaturesCommandTest extends TestCase
{
    use DatabaseTransactions;

    public function test_command_syncs_modules_and_features_with_root_routes_grouped_per_module(): void
    {
        $this->artisan('core:module:sync:system-features')
            ->expectsOutputToContain('System modules and features synchronized.')
            ->expectsOutputToContain('module_count:')
            ->expectsOutputToContain('feature_count:')
            ->assertSuccessful();

        $iamModule = SystemModule::query()->where('module', 'IAM')->first();
        $iamRootFeature = SystemFeature::query()
            ->where('features_folder', 'IAM.IAM')
            ->first();
        $masterRootFeature = SystemFeature::query()
            ->where('features_folder', 'Master.Master')
            ->first();
        $krsFeature = SystemFeature::query()
            ->where('features_folder', 'Akademik.KRS')
            ->first();

        self::assertNotNull($iamModule);
        self::assertSame('App\\Modules\\IAM', $iamModule?->namespace);
        self::assertNotNull($iamRootFeature);
        self::assertSame('App\\Modules\\IAM\\Presentation\\Routes', $iamRootFeature?->namespace);
        self::assertIsArray($iamRootFeature?->description);
        self::assertSame(
            'Endpoint IAM untuk User.',
            $iamRootFeature?->description['App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController'] ?? null
        );
        self::assertSame(
            'Endpoint IAM untuk Role.',
            $iamRootFeature?->description['App\\Modules\\IAM\\Presentation\\Http\\Controllers\\RoleController'] ?? null
        );
        self::assertNotNull($masterRootFeature);
        self::assertSame('App\\Modules\\Master\\Presentation\\Routes', $masterRootFeature?->namespace);
        self::assertSame(
            'Endpoint Master untuk Hari.',
            $masterRootFeature?->description['App\\Modules\\Master\\Presentation\\Http\\Controllers\\HariController'] ?? null
        );
        self::assertNotNull($krsFeature);
        self::assertSame(
            'Endpoint Akademik untuk KRS Register.',
            $krsFeature?->description['App\\Modules\\Akademik\\Presentation\\Http\\Controllers\\KRS\\RegisterController'] ?? null
        );
        self::assertSame(
            'Endpoint Akademik untuk KRS Matkul.',
            $krsFeature?->description['App\\Modules\\Akademik\\Presentation\\Http\\Controllers\\KRS\\MatkulController'] ?? null
        );
        self::assertNotNull(SystemFeature::query()->where('features_folder', 'IAM.Users')->first());
    }

    public function test_command_refuses_reset_without_force(): void
    {
        $this->artisan('core:module:sync:system-features', [
            '--reset' => true,
        ])
            ->expectsOutputToContain('Gunakan --force bersama --reset untuk menghapus seluruh data katalog sistem sebelum sync.')
            ->assertFailed();
    }

    public function test_command_can_reset_legacy_rows_and_sync_new_catalog(): void
    {
        SystemFeature::query()->where('features_folder', 'IAM.Users')->delete();
        SystemModule::query()->where('module', 'Shared')->delete();

        $legacyModule = SystemModule::query()->create([
            'module' => 'Shared',
            'namespace' => null,
            'description' => null,
            'is_system' => true,
            'is_active' => true,
        ]);

        SystemFeature::query()->create([
            'id_system_modules' => $legacyModule->getKey(),
            'features_folder' => 'IAM.Users',
            'namespace' => 'App\\Modules\\IAM\\Presentation\\Routes',
            'description' => [
                'App\\Modules\\IAM\\Presentation\\Http\\Controllers\\UserController' => 'Legacy row',
            ],
            'is_system' => true,
            'is_active' => true,
        ]);

        $this->artisan('core:module:sync:system-features', [
            '--reset' => true,
            '--force' => true,
        ])
            ->expectsOutputToContain('System modules and features synchronized.')
            ->assertSuccessful();

        self::assertNull(SystemModule::query()->where('module', 'Shared')->first());
        self::assertNull(SystemFeature::query()->where('features_folder', 'IAM.Users')->first());
        self::assertNotNull(SystemFeature::query()->where('features_folder', 'IAM.IAM')->first());
        self::assertNotNull(SystemFeature::query()->where('features_folder', 'Master.Master')->first());

        $this->artisan('core:module:sync:system-features')
            ->expectsOutputToContain('module_created_count: 0')
            ->expectsOutputToContain('module_updated_count: 0')
            ->expectsOutputToContain('feature_created_count: 0')
            ->expectsOutputToContain('feature_updated_count: 0')
            ->assertSuccessful();
    }
}
