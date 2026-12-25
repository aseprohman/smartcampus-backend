<?php

namespace Tests\Unit\Programmability;

use App\Core\Application\Support\Programmability\DatabaseObjectDefinition;
use App\Core\Application\Support\Programmability\DatabaseObjectManifest;
use App\Core\Application\Support\Programmability\DatabaseObjectManifestRepository;
use App\Core\Application\Support\Programmability\DatabaseObjectMigrationGenerator;
use App\Core\Application\Support\Programmability\DatabaseObjectNumberRangeParser;
use App\Core\Application\Support\Programmability\DatabaseObjectPathResolver;
use DateTimeImmutable;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

final class DatabaseObjectMigrationGeneratorTest extends TestCase
{
    public function test_it_auto_includes_internal_dependencies_and_splits_files_per_type(): void
    {
        $filesystem = new Filesystem();
        $basePath = sys_get_temp_dir().'/db-object-migration-generator-'.bin2hex(random_bytes(6));
        $resolver = new DatabaseObjectPathResolver($basePath);
        $manifestRepository = new DatabaseObjectManifestRepository($filesystem);
        $generator = new DatabaseObjectMigrationGenerator(
            pathResolver: $resolver,
            manifestRepository: $manifestRepository,
            numberParser: new DatabaseObjectNumberRangeParser(),
            files: $filesystem,
        );

        $manifestPath = $resolver->programmabilityDirectory('Keuangan', 'Beasiswa').'/db_objects_public_ordered.json';
        $manifestRepository->write(new DatabaseObjectManifest(
            module: 'Keuangan',
            folder: 'Beasiswa',
            connection: 'pgsql',
            schema: 'public',
            generatedAt: new DateTimeImmutable('2026-05-20T00:00:00+07:00'),
            objects: [
                new DatabaseObjectDefinition(
                    manifestNumber: 1,
                    type: 'function',
                    schema: 'public',
                    name: 'fn_base_helper',
                    identity: 'public.fn_base_helper()',
                    qualifiedName: 'public.fn_base_helper()',
                    createSql: "CREATE OR REPLACE FUNCTION public.fn_base_helper()\n RETURNS integer\n LANGUAGE plpgsql\nAS \$function$\nBEGIN\n    RETURN 1;\nEND;\n\$function$;",
                    dropSql: 'DROP FUNCTION IF EXISTS public.fn_base_helper();',
                    dependsOn: [],
                    externalDependencies: [],
                ),
                new DatabaseObjectDefinition(
                    manifestNumber: 2,
                    type: 'procedure',
                    schema: 'public',
                    name: 'sp_do_sync',
                    identity: 'public.sp_do_sync()',
                    qualifiedName: 'public.sp_do_sync()',
                    createSql: "CREATE OR REPLACE PROCEDURE public.sp_do_sync()\n LANGUAGE plpgsql\nAS \$procedure$\nBEGIN\n    PERFORM public.fn_base_helper();\nEND;\n\$procedure$;",
                    dropSql: 'DROP PROCEDURE IF EXISTS public.sp_do_sync();',
                    dependsOn: [1],
                    externalDependencies: ['public.sample_table'],
                ),
                new DatabaseObjectDefinition(
                    manifestNumber: 3,
                    type: 'trigger',
                    schema: 'public',
                    name: 'trg_sync_sample_table',
                    identity: 'public.trg_sync_sample_table',
                    qualifiedName: 'public.trg_sync_sample_table',
                    createSql: "DROP TRIGGER IF EXISTS trg_sync_sample_table ON public.sample_table;\nCREATE TRIGGER trg_sync_sample_table AFTER INSERT ON public.sample_table FOR EACH ROW EXECUTE FUNCTION public.fn_base_helper();",
                    dropSql: 'DROP TRIGGER IF EXISTS trg_sync_sample_table ON public.sample_table;',
                    dependsOn: [1],
                    externalDependencies: ['public.sample_table'],
                    tableSchema: 'public',
                    tableName: 'sample_table',
                ),
            ],
        ), $manifestPath, true);

        $result = $generator->generate(
            module: 'Keuangan',
            folder: 'Beasiswa',
            numbers: '2,3',
            fromList: $manifestPath,
            schema: 'public',
            force: false,
            dryRun: false,
        );

        self::assertSame([2, 3], $result->selectedNumbers);
        self::assertSame([1], $result->autoIncludedNumbers);
        self::assertCount(3, $result->writtenPaths);

        $functionFile = current(array_filter(
            $result->writtenPaths,
            static fn (string $path): bool => str_contains($path, '_functions.php')
        ));
        $procedureFile = current(array_filter(
            $result->writtenPaths,
            static fn (string $path): bool => str_contains($path, '_procedures.php')
        ));
        $triggerFile = current(array_filter(
            $result->writtenPaths,
            static fn (string $path): bool => str_contains($path, '_triggers.php')
        ));

        self::assertIsString($functionFile);
        self::assertIsString($procedureFile);
        self::assertIsString($triggerFile);
        self::assertStringContainsString('DROP FUNCTION IF EXISTS public.fn_base_helper();', $filesystem->get($functionFile));
        self::assertStringContainsString('DROP PROCEDURE IF EXISTS public.sp_do_sync();', $filesystem->get($procedureFile));
        self::assertStringContainsString('DROP TRIGGER IF EXISTS trg_sync_sample_table ON public.sample_table;', $filesystem->get($triggerFile));
    }
}
