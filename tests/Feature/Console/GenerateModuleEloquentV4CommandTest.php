<?php

namespace Tests\Feature\Console;

use App\Core\Application\Commands\GenerateModuleEloquentV4Command;
use App\Core\Application\Support\Scaffolding\ModuleCrudScaffoldV4Generator;
use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;
use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

final class GenerateModuleEloquentV4CommandTest extends TestCase
{
    public function test_command_generates_eloquent_models_only_for_multiple_tables(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-command-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureEloquentOnlyFakeSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'Akademik',
            '--folder' => 'Referensi',
            '--tabel' => ['krs,krs_detail'],
        ])
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/Krs.php');
        self::assertFileExists($basePath.'/app/Modules/Akademik/Infrastructure/Eloquent/Referensi/KrsDetail.php');
    }

    public function test_command_interactively_generates_missing_related_model_then_retries_main_model(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-interactive-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureCrossModuleRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
            '--interactive' => '1',
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileExists($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');

        $contents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $contents);
        self::assertStringContainsString('public function refAgama(): BelongsTo', $contents);
    }

    public function test_command_by_default_generates_only_root_model_and_reports_missing_dependencies(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-recursive-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureRecursiveRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
        ])
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_data')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefKategori.php');

        $rootContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringNotContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $rootContents);
        self::assertStringNotContainsString('public function refAgama(): BelongsTo', $rootContents);
    }

    public function test_command_dry_run_resolves_recursive_dependencies_without_writing_files(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-dry-run-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureRecursiveRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
            '--dry-run' => true,
            '--interactive' => '1',
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->expectsOutputToContain(' - planned:')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_kategori')
            ->assertExitCode(0);

        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefKategori.php');
    }

    public function test_command_continues_generating_other_first_level_relations_when_one_has_nested_missing_dependency(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-multi-direct-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureMultiDirectRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
            '--interactive' => '1',
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsQuestion('Pilih mode generation untuk tabel [m_status] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_status]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_status] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_kategori')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MStatus.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefKategori.php');
    }

    public function test_command_interactive_prompts_support_back_navigation_for_eloquent_flow(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-back-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureCrossModuleRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
            '--interactive' => '1',
        ])
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', 'back')
            ->expectsOutputToContain('Sudah di langkah pertama.')
            ->expectsQuestion('Pilih mode generation untuk tabel [m_ref_data] (1=scaffold, 2=model only)', '2')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Wrong')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'back')
            ->expectsQuestion('Module target untuk tabel [m_ref_data]', 'Master')
            ->expectsQuestion('Folder target untuk tabel [m_ref_data] (kosongkan untuk root Eloquent)', 'Global')
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Wrong');
    }

    public function test_command_interactive_option_one_on_non_interactive_console_follows_console_mode_without_prompt(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-non-interactive-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureCrossModuleRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $command = $this->app->make(GenerateModuleEloquentV4Command::class);
        $command->setLaravel($this->app);

        $tester = new CommandTester($command);
        $exitCode = $tester->execute([
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
            '--interactive' => '1',
        ], ['interactive' => false]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Eloquent v4 generation completed.', $tester->getDisplay());
        self::assertStringContainsString('Failed dependencies:', $tester->getDisplay());
        self::assertStringNotContainsString('Gunakan console interaktif', $tester->getDisplay());
    }

    public function test_command_default_non_interactive_mode_does_not_prompt_and_generates_root_model_only(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-default-non-interactive-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureCrossModuleRelationSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
        ])
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->expectsOutputToContain('Failed dependencies:')
            ->expectsOutputToContain('[failed-dependency] m_ref_data')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertFileDoesNotExist($basePath.'/app/Modules/Master/Infrastructure/Eloquent/Global/MRefData.php');

        $rootContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringNotContainsString('use App\\Modules\\Master\\Infrastructure\\Eloquent\\Global\\MRefData;', $rootContents);
        self::assertStringNotContainsString('public function refAgama(): BelongsTo', $rootContents);
    }

    public function test_command_reports_unique_failed_dependency_tables_without_false_self_reference(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-unique-failed-dependencies-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new FeatureUniqueFailedDependencySchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $command = $this->app->make(GenerateModuleEloquentV4Command::class);
        $command->setLaravel($this->app);

        $tester = new CommandTester($command);
        $exitCode = $tester->execute([
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata'],
        ], ['interactive' => false]);

        self::assertSame(0, $exitCode);

        $display = $tester->getDisplay();
        self::assertStringContainsString('[failed-dependency] m_ref_data', $display);
        self::assertStringContainsString('[failed-dependency] hr_jenis', $display);
        self::assertStringContainsString('[failed-dependency] hr_biodata_attachment', $display);
        self::assertStringNotContainsString('[failed-dependency] file', $display);
        self::assertSame(0, preg_match_all('/^\s+\[failed-dependency\] hr_biodata$/m', $display));
        self::assertSame(1, substr_count($display, '[failed-dependency] m_ref_data'));

        $modelContents = $filesystem->get($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodata.php');
        self::assertStringContainsString('use App\\Modules\\Shared\\Infrastructure\\Eloquent\\Documents\\File;', $modelContents);
        self::assertStringContainsString('public function photo(): BelongsTo', $modelContents);
    }

    public function test_command_fails_with_alert_when_root_table_is_missing_from_physical_schema(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-missing-root-table-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new MissingRootTableSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'HR',
            '--folder' => 'Profile',
            '--tabel' => ['public.hr_biodata_missing'],
        ])
            ->expectsOutputToContain('Sumber DB [hr_biodata_missing] tidak ditemukan sebagai table, view, or materialized view di schema fisik database aktif.')
            ->assertExitCode(1);

        self::assertFileDoesNotExist($basePath.'/app/Modules/HR/Infrastructure/Eloquent/Profile/HrBiodataMissing.php');
    }

    public function test_command_falls_back_to_view_when_table_is_not_found(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-view-fallback-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new ViewRootSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'Keuangan',
            '--folder' => 'Report',
            '--tabel' => ['vw_sum_piutang_mhs_smtlalu'],
        ])
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Report/VwSumPiutangMhsSmtlalu.php');
    }

    public function test_command_falls_back_to_materialized_view_when_table_and_view_are_not_found(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/module-eloquent-v4-matview-fallback-'.bin2hex(random_bytes(6));
        $bootstrapPath = $basePath.'/bootstrap/providers.php';

        $filesystem->ensureDirectoryExists(dirname($bootstrapPath));
        $filesystem->put($bootstrapPath, "<?php\n\nreturn [\n];\n");

        $generator = new ModuleCrudScaffoldV4Generator(
            inspector: new MaterializedViewRootSchemaInspectorV4(),
            files: $filesystem,
            basePath: $basePath,
            bootstrapProvidersPath: $bootstrapPath,
        );

        $this->app->bind(ModuleCrudScaffoldV4Generator::class, static fn () => $generator);

        $this->artisan('core:module:eloquentv4', [
            'module' => 'Keuangan',
            '--folder' => 'Report',
            '--tabel' => ['mv_ringkasan_tagihan'],
        ])
            ->expectsOutputToContain('Eloquent v4 generation completed.')
            ->assertExitCode(0);

        self::assertFileExists($basePath.'/app/Modules/Keuangan/Infrastructure/Eloquent/Report/MvRingkasanTagihan.php');
    }
}

final class FeatureEloquentOnlyFakeSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'krs' => [
                'table' => 'krs',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'kode', 'type_name' => 'varchar', 'type' => 'character varying(30)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'status', 'type_name' => 'varchar', 'type' => 'character varying(20)', 'nullable' => false, 'default' => "'draft'::character varying", 'auto_increment' => false],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'type' => 'timestamp with time zone', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'krs_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                    ['name' => 'krs_kode_unique', 'columns' => ['kode'], 'type' => 'btree', 'unique' => true, 'primary' => false],
                ],
                'foreign_keys' => [],
            ],
            'krs_detail' => [
                'table' => 'krs_detail',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_krs', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'mata_kuliah', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'sks', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => '0', 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'krs_detail_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'krs_detail_krs_fk',
                        'columns' => ['id_krs'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'krs',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'restrict',
                    ],
                ],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['krs', 'krs_detail'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['krs', 'krs_detail'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class FeatureCrossModuleRelationSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama_lengkap', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'm_ref_data'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'm_ref_data'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class FeatureRecursiveRelationSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama_lengkap', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_kategori', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'm_ref_data_id_ref_kategori_foreign',
                        'columns' => ['id_ref_kategori'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_kategori',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_kategori' => [
                'table' => 'm_ref_kategori',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_kategori_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'm_ref_data', 'm_ref_kategori'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'm_ref_data', 'm_ref_kategori'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class FeatureMultiDirectRelationSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama_lengkap', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_status', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'hr_biodata_id_status_foreign',
                        'columns' => ['id_status'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_status',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data' => [
                'table' => 'm_ref_data',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_kategori', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_data_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'm_ref_data_id_ref_kategori_foreign',
                        'columns' => ['id_ref_kategori'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_kategori',
                        'foreign_columns' => ['id'],
                        'on_update' => 'no action',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_status' => [
                'table' => 'm_status',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(100)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_status_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'm_ref_kategori' => [
                'table' => 'm_ref_kategori',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'm_ref_kategori_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['hr_biodata', 'm_ref_data', 'm_status', 'm_ref_kategori'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'm_ref_data', 'm_status', 'm_ref_kategori'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class FeatureUniqueFailedDependencySchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        return match ($table) {
            'hr_biodata' => [
                'table' => 'hr_biodata',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_ref_agama', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_ref_marital', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_hr_jenis', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_photo', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_id_ref_agama_foreign',
                        'columns' => ['id_ref_agama'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'hr_biodata_id_ref_marital_foreign',
                        'columns' => ['id_ref_marital'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'm_ref_data',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'hr_biodata_id_hr_jenis_foreign',
                        'columns' => ['id_hr_jenis'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'hr_jenis',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                    [
                        'name' => 'hr_biodata_id_photo_foreign',
                        'columns' => ['id_photo'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'file',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'hr_biodata_attachment' => [
                'table' => 'hr_biodata_attachment',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                    ['name' => 'id_hr_biodata', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                    ['name' => 'id_file', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ],
                'indexes' => [
                    ['name' => 'hr_biodata_attachment_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [
                    [
                        'name' => 'hr_biodata_attachment_id_hr_biodata_foreign',
                        'columns' => ['id_hr_biodata'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'hr_biodata',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'cascade',
                    ],
                    [
                        'name' => 'hr_biodata_attachment_id_file_foreign',
                        'columns' => ['id_file'],
                        'foreign_schema' => 'public',
                        'foreign_table' => 'file',
                        'foreign_columns' => ['id'],
                        'on_update' => 'cascade',
                        'on_delete' => 'set null',
                    ],
                ],
            ],
            'm_ref_data', 'hr_jenis', 'file' => [
                'table' => $table,
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => true],
                ],
                'indexes' => [
                    ['name' => $table.'_pkey', 'columns' => ['id'], 'type' => 'btree', 'unique' => true, 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            default => throw new \RuntimeException('Unknown table ['.$table.']'),
        };
    }

    public function getTableListing(?string $connection = null): array
    {
        return ['public.hr_biodata', 'public.hr_biodata_attachment', 'public.m_ref_data', 'public.hr_jenis', 'public.file'];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return in_array($this->normalizeTable($table), ['hr_biodata', 'hr_biodata_attachment', 'm_ref_data', 'hr_jenis', 'file'], true);
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class MissingRootTableSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        throw new \RuntimeException('inspectTable should not be called when the root table is missing.');
    }

    public function getTableListing(?string $connection = null): array
    {
        return [];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return false;
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        return false;
    }
}

final class ViewRootSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        if ($table !== 'vw_sum_piutang_mhs_smtlalu') {
            throw new \RuntimeException('Unknown table ['.$table.']');
        }

        return [
            'table' => 'vw_sum_piutang_mhs_smtlalu',
            'columns' => [
                ['name' => 'id_mahasiswa_account', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ['name' => 'nama', 'type_name' => 'varchar', 'type' => 'character varying(255)', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ['name' => 'total_tagihan', 'type_name' => 'numeric', 'type' => 'numeric(14,2)', 'nullable' => true, 'default' => null, 'auto_increment' => false],
            ],
            'indexes' => [],
            'foreign_keys' => [],
        ];
    }

    public function getTableListing(?string $connection = null): array
    {
        return [];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return false;
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $definedColumn) {
            if (($definedColumn['name'] ?? null) === $column) {
                return true;
            }
        }

        return false;
    }

    public function hasView(string $table, ?string $connection = null): bool
    {
        return $this->normalizeTable($table) === 'vw_sum_piutang_mhs_smtlalu';
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}

final class MaterializedViewRootSchemaInspectorV4 implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        throw new \RuntimeException('inspectTable should not be used for materialized view fallback.');
    }

    public function getTableListing(?string $connection = null): array
    {
        return [];
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return false;
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        return false;
    }

    public function hasView(string $table, ?string $connection = null): bool
    {
        return false;
    }

    public function hasMaterializedView(string $table, ?string $connection = null): bool
    {
        return $this->normalizeTable($table) === 'mv_ringkasan_tagihan';
    }

    public function inspectMaterializedView(string $table, ?string $connection = null): array
    {
        $table = $this->normalizeTable($table);

        if ($table !== 'mv_ringkasan_tagihan') {
            throw new \RuntimeException('Unknown materialized view ['.$table.']');
        }

        return [
            'table' => 'mv_ringkasan_tagihan',
            'columns' => [
                ['name' => 'id_mahasiswa_account', 'type_name' => 'int4', 'type' => 'integer', 'nullable' => false, 'default' => null, 'auto_increment' => false],
                ['name' => 'periode', 'type_name' => 'varchar', 'type' => 'character varying(50)', 'nullable' => true, 'default' => null, 'auto_increment' => false],
                ['name' => 'nominal', 'type_name' => 'numeric', 'type' => 'numeric(14,2)', 'nullable' => true, 'default' => null, 'auto_increment' => false],
            ],
            'indexes' => [],
            'foreign_keys' => [],
        ];
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
    }
}
