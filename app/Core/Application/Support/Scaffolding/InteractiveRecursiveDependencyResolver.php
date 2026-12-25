<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

final class InteractiveRecursiveDependencyResolver
{
    private const BACK_COMMAND = 'back';

    public function resolveEloquent(
        Command $command,
        ModuleCrudScaffoldV4Generator $generator,
        CrudScaffoldV3Options $options,
        bool $interactive,
    ): CrudScaffoldResult {
        return $this->resolve(
            command: $command,
            generator: $generator,
            options: $options,
            interactive: $interactive,
            operation: static fn (CrudScaffoldV3Options $runOptions): CrudScaffoldResult => $generator->generateEloquentOnly($runOptions),
        );
    }

    public function resolveScaffold(
        Command $command,
        ModuleCrudScaffoldV4Generator $generator,
        CrudScaffoldV3Options $options,
        bool $interactive,
    ): CrudScaffoldResult {
        return $this->resolve(
            command: $command,
            generator: $generator,
            options: $options,
            interactive: $interactive,
            operation: static fn (CrudScaffoldV3Options $runOptions): CrudScaffoldResult => $generator->generate($runOptions),
        );
    }

    /**
     * @param callable(CrudScaffoldV3Options): CrudScaffoldResult $operation
     * @return array{result:CrudScaffoldResult,registry:array<string,array<string,mixed>>}
     */
    private function runOperation(
        Command $command,
        ModuleCrudScaffoldV4Generator $generator,
        CrudScaffoldV3Options $options,
        bool $interactive,
        callable $operation,
        array $registry,
    ): array {
        $this->registerPlannedModels($generator, $options);
        $aggregate = new CrudScaffoldResult();

        while (true) {
            try {
                $result = $operation($options);

                return [
                    'result' => $this->mergeResults($aggregate, $result),
                    'registry' => $registry,
                ];
            } catch (MissingRelatedModelException $exception) {
                if (! $interactive) {
                    if ($options->allowNonInteractiveMissingDependencies) {
                        $aggregate->addFailedDependency(
                            $exception->sourceTable,
                            $exception->relationName,
                            $exception->foreignTable,
                            (string) ($options->dependencyGenerationMode ?? 'root'),
                        );

                        return [
                            'result' => $aggregate,
                            'registry' => $registry,
                        ];
                    }

                    throw new RuntimeException(sprintf(
                        "%s Gunakan console interaktif untuk menentukan generation mode, module, dan folder target tabel [%s].",
                        $exception->getMessage(),
                        $exception->foreignTable,
                    ), previous: $exception);
                }

                $resolved = $this->resolveDependency(
                    command: $command,
                    generator: $generator,
                    exception: $exception,
                    rootOptions: $options,
                    interactive: $interactive,
                    registry: $registry,
                );

                $registry = $resolved['registry'];
                $aggregate = $this->mergeResults($aggregate, $resolved['result']);
                $this->registerPlannedModels($generator, $options);
            }
        }
    }

    /**
     * @param callable(CrudScaffoldV3Options): CrudScaffoldResult $operation
     */
    private function resolve(
        Command $command,
        ModuleCrudScaffoldV4Generator $generator,
        CrudScaffoldV3Options $options,
        bool $interactive,
        callable $operation,
    ): CrudScaffoldResult {
        $aggregate = new CrudScaffoldResult();
        $registry = [];

        $resolved = $this->runOperation($command, $generator, $options, $interactive, $operation, $registry);

        return $this->mergeResults($aggregate, $resolved['result']);
    }

    /**
     * @param array<string, array<string,mixed>> $registry
     * @return array{result:CrudScaffoldResult,registry:array<string,array<string,mixed>>}
     */
    private function resolveDependency(
        Command $command,
        ModuleCrudScaffoldV4Generator $generator,
        MissingRelatedModelException $exception,
        CrudScaffoldV3Options $rootOptions,
        bool $interactive,
        array $registry,
    ): array {
        $table = $this->normalizeTable($exception->foreignTable);

        if (! $generator->hasTable($table, $rootOptions->connection)) {
            throw new RuntimeException(sprintf(
                'Tabel target [%s] untuk relasi [%s] pada tabel [%s] tidak ditemukan di database aktif.',
                $table,
                $exception->relationName,
                $exception->sourceTable,
            ), previous: $exception);
        }

        if (isset($registry[$table]['status']) && $registry[$table]['status'] === 'completed') {
            return ['result' => new CrudScaffoldResult(), 'registry' => $registry];
        }

        if (isset($registry[$table]['status']) && $registry[$table]['status'] === 'in_progress') {
            throw new RuntimeException(sprintf(
                'Dependency cycle terdeteksi saat menyelesaikan tabel [%s] dari relasi [%s] pada tabel [%s].',
                $table,
                $exception->relationName,
                $exception->sourceTable,
            ), previous: $exception);
        }

        if (! isset($registry[$table])) {
            $command->warn(sprintf(
                'Model relasi untuk tabel [%s] belum ada. Sumber: [%s], relasi: [%s].',
                $table,
                $exception->sourceTable,
                $exception->relationName,
            ));

            $registry[$table] = $this->collectDecision($command, $table);
            $registry[$table]['status'] = 'decision_collected';
        }

        $decision = $registry[$table];
        $dependencyOptions = $this->dependencyOptionsFromDecision($generator, $decision, $table, $rootOptions);
        $reference = $generator->describeModelReference($decision['module'], $table, $dependencyOptions);

        $generator->registerResolvedModel([
            'table' => $reference['table'],
            'model_fqcn' => $reference['model_fqcn'],
            'model_namespace' => $reference['model_namespace'],
            'model_short_name' => $reference['model_short_name'],
        ]);

        $registry[$table]['status'] = 'in_progress';

        try {
            $resolved = $this->runOperation(
                command: $command,
                generator: $generator,
                options: $dependencyOptions,
                interactive: $interactive,
                operation: $decision['generation_mode'] === 'scaffold'
                    ? static fn (CrudScaffoldV3Options $runOptions): CrudScaffoldResult => $generator->generate($runOptions)
                    : static fn (CrudScaffoldV3Options $runOptions): CrudScaffoldResult => $generator->generateEloquentOnly($runOptions),
                registry: $registry,
            );
        } catch (\Throwable $throwable) {
            $registry[$table]['status'] = 'decision_collected';

            throw $throwable;
        }

        $registry = $resolved['registry'];
        $registry[$table]['status'] = 'completed';

        return ['result' => $resolved['result'], 'registry' => $registry];
    }

    /**
     * @return array<string,mixed>
     */
    private function collectDecision(Command $command, string $table): array
    {
        $decision = [];
        $stepOrder = ['generation_mode', 'module', 'folder', 'route', 'bulk', 'expand_details', 'validation', 'actions', 'statuses', 'parent'];
        $index = 0;

        while ($index < count($stepOrder)) {
            $step = $stepOrder[$index];

            if (! $this->shouldPromptStep($step, $decision)) {
                $this->forgetSubsequentDecisionKeys($decision, $stepOrder, $index);
                $index++;
                continue;
            }

            $response = $this->askStep($command, $table, $step, $decision);

            if ($response['type'] === 'back') {
                if ($index === 0) {
                    $command->line('Sudah di langkah pertama.');
                    continue;
                }

                $index--;
                continue;
            }

            $decision[$step] = $response['value'];
            $this->forgetSubsequentDecisionKeys($decision, $stepOrder, $index);
            $index++;
        }

        $decision['mode'] = 'auto';

        if (($decision['generation_mode'] ?? null) === 'scaffold' && ($decision['expand_details'] ?? '0') === '0') {
            $decision['validation'] = 'on';
            $decision['actions'] = ['index', 'show', 'store', 'update', 'destroy'];
            $decision['statuses'] = [];
            $decision['parent'] = null;
        }

        unset($decision['expand_details']);

        return $decision;
    }

    /**
     * @param array<string,mixed> $decision
     */
    private function dependencyOptionsFromDecision(
        ModuleCrudScaffoldV4Generator $generator,
        array $decision,
        string $table,
        CrudScaffoldV3Options $rootOptions,
    ): CrudScaffoldV3Options
    {
        if ($decision['generation_mode'] === 'model_only') {
            return new CrudScaffoldV3Options(
                module: $decision['module'],
                tables: [$table],
                folder: $decision['folder'],
                force: $rootOptions->force,
                dryRun: $rootOptions->dryRun,
                connection: $rootOptions->connection,
                tolerateMissingRelatedModels: true,
                dependencyGenerationMode: 'model_only',
            );
        }

        return new CrudScaffoldV3Options(
            module: $decision['module'],
            tables: [$table],
            mode: $generator->inferInteractiveScaffoldMode(
                $decision['module'],
                $table,
                $decision['folder'],
            ),
            validationEnabled: $decision['validation'] === 'on',
            bulkEnabled: $decision['bulk'] === '1',
            parent: $decision['parent'],
            route: $decision['route'],
            folder: $decision['folder'],
            actions: $decision['actions'],
            statuses: $decision['statuses'],
            force: $rootOptions->force,
            dryRun: $rootOptions->dryRun,
            connection: $rootOptions->connection,
            tolerateMissingRelatedModels: true,
            dependencyGenerationMode: 'scaffold',
        );
    }

    private function registerPlannedModels(ModuleCrudScaffoldV4Generator $generator, CrudScaffoldV3Options $options): void
    {
        foreach ($options->tables as $table) {
            $reference = $generator->describeModelReference($options->module, $table, $options);
            $generator->registerResolvedModel([
                'table' => $reference['table'],
                'model_fqcn' => $reference['model_fqcn'],
                'model_namespace' => $reference['model_namespace'],
                'model_short_name' => $reference['model_short_name'],
            ]);
        }
    }

    private function mergeResults(CrudScaffoldResult $left, CrudScaffoldResult $right): CrudScaffoldResult
    {
        return new CrudScaffoldResult(
            written: array_values(array_unique([...$left->written, ...$right->written])),
            updated: array_values(array_unique([...$left->updated, ...$right->updated])),
            skipped: array_values(array_unique([...$left->skipped, ...$right->skipped])),
            planned: array_values(array_unique([...$left->planned, ...$right->planned])),
            failedDependencies: $this->mergeFailedDependencies($left->failedDependencies, $right->failedDependencies),
        );
    }

    /**
     * @param array<int, array{source_table:string,relation_name:string,foreign_table:string,generation_mode:string}> $left
     * @param array<int, array{source_table:string,relation_name:string,foreign_table:string,generation_mode:string}> $right
     * @return array<int, array{source_table:string,relation_name:string,foreign_table:string,generation_mode:string}>
     */
    private function mergeFailedDependencies(array $left, array $right): array
    {
        $merged = [];
        $seen = [];

        foreach ([...$left, ...$right] as $item) {
            $key = implode('|', [
                (string) ($item['source_table'] ?? ''),
                (string) ($item['relation_name'] ?? ''),
                (string) ($item['foreign_table'] ?? ''),
                (string) ($item['generation_mode'] ?? ''),
            ]);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $merged[] = $item;
        }

        return $merged;
    }

    /**
     * @param array<string, mixed> $decision
     * @return array{type:string,value?:mixed}
     */
    private function askStep(Command $command, string $table, string $step, array $decision): array
    {
        while (true) {
            $answer = trim((string) $command->ask($this->promptForStep($table, $step, $decision)));
            $result = $this->parseStepAnswer($step, $answer);

            if ($result['type'] === 'back') {
                return $result;
            }

            if ($result['type'] === 'value') {
                return $result;
            }

            $command->error($result['error']);
        }
    }

    /**
     * @param array<string, mixed> $decision
     */
    private function shouldPromptStep(string $step, array $decision): bool
    {
        $generationMode = $decision['generation_mode'] ?? null;
        $expandDetails = $decision['expand_details'] ?? null;

        return match ($step) {
            'route', 'bulk', 'expand_details' => $generationMode === 'scaffold',
            'validation', 'actions', 'statuses', 'parent' => $generationMode === 'scaffold' && $expandDetails === '1',
            default => true,
        };
    }

    /**
     * @param array<string, mixed> $decision
     */
    private function promptForStep(string $table, string $step, array $decision): string
    {
        return match ($step) {
            'generation_mode' => sprintf('Pilih mode generation untuk tabel [%s] (1=scaffold, 2=model only)', $table),
            'module' => sprintf('Module target untuk tabel [%s]', $table),
            'folder' => ($decision['generation_mode'] ?? null) === 'scaffold'
                ? sprintf('Folder target untuk tabel [%s] (kosongkan untuk root)', $table)
                : sprintf('Folder target untuk tabel [%s] (kosongkan untuk root Eloquent)', $table),
            'route' => sprintf('Route untuk scaffold tabel [%s]', $table),
            'bulk' => sprintf('Bulk untuk tabel [%s] (1/0)', $table),
            'expand_details' => sprintf('Expand scaffold detail untuk tabel [%s] (1/0)', $table),
            'validation' => sprintf('Validation untuk tabel [%s] (1=on, 2=off)', $table),
            'actions' => sprintf('Actions untuk tabel [%s] (pisahkan dengan koma)', $table),
            'statuses' => sprintf('Statuses untuk tabel [%s] (kosongkan jika tidak ada)', $table),
            'parent' => sprintf('Parent untuk tabel [%s] (kosongkan jika tidak subresource)', $table),
            default => throw new RuntimeException(sprintf('Unknown interactive step [%s].', $step)),
        };
    }

    /**
     * @return array{type:string,value?:mixed,error?:string}
     */
    private function parseStepAnswer(string $step, string $answer): array
    {
        if (strtolower($answer) === self::BACK_COMMAND) {
            return ['type' => 'back'];
        }

        return match ($step) {
            'generation_mode' => $this->parseMappedChoiceAnswer($answer, ['1' => 'scaffold', '2' => 'model_only'], 'Pilihan mode generation harus 1 atau 2.'),
            'module' => $this->parseModuleAnswer($answer),
            'folder' => $this->parseFolderAnswer($answer),
            'route' => $this->parseRouteAnswer($answer),
            'bulk' => $this->parseMappedChoiceAnswer($answer, ['1' => '1', '0' => '0'], 'Pilihan bulk harus 1 atau 0.'),
            'expand_details' => $this->parseMappedChoiceAnswer($answer, ['1' => '1', '0' => '0'], 'Pilihan expand scaffold detail harus 1 atau 0.'),
            'validation' => $this->parseMappedChoiceAnswer($answer, ['1' => 'on', '2' => 'off'], 'Pilihan validation harus 1 atau 2.'),
            'actions' => $this->parseActionsAnswer($answer),
            'statuses' => $this->parseStatusesAnswer($answer),
            'parent' => ['type' => 'value', 'value' => $this->normalizeOptionalParent($answer)],
            default => throw new RuntimeException(sprintf('Unknown interactive step [%s].', $step)),
        };
    }

    /**
     * @param array<string, string> $mapping
     * @return array{type:string,value?:string,error?:string}
     */
    private function parseMappedChoiceAnswer(string $answer, array $mapping, string $error): array
    {
        if (array_key_exists($answer, $mapping)) {
            return ['type' => 'value', 'value' => $mapping[$answer]];
        }

        return ['type' => 'error', 'error' => $error];
    }

    /**
     * @return array{type:string,value?:string,error?:string}
     */
    private function parseModuleAnswer(string $answer): array
    {
        $module = Str::studly(trim($answer));

        if ($module === '') {
            return ['type' => 'error', 'error' => 'Module target tidak boleh kosong.'];
        }

        return ['type' => 'value', 'value' => $module];
    }

    /**
     * @return array{type:string,value?:string|null,error?:string}
     */
    private function parseFolderAnswer(string $answer): array
    {
        $folder = $this->normalizeOptionalFolder($answer);

        if ($folder === false) {
            return ['type' => 'error', 'error' => 'Folder target tidak valid.'];
        }

        return ['type' => 'value', 'value' => $folder];
    }

    /**
     * @return array{type:string,value?:string,error?:string}
     */
    private function parseRouteAnswer(string $answer): array
    {
        $route = trim($answer);

        if ($route === '') {
            return ['type' => 'error', 'error' => 'Route scaffold tidak boleh kosong.'];
        }

        return ['type' => 'value', 'value' => $route];
    }

    /**
     * @return array{type:string,value?:array<int,string>,error?:string}
     */
    private function parseActionsAnswer(string $answer): array
    {
        $actions = $this->parseCsvOption($answer, ['index', 'show', 'store', 'update', 'destroy']);

        if ($actions === null) {
            return ['type' => 'error', 'error' => 'Actions hanya boleh berisi index, show, store, update, destroy.'];
        }

        return ['type' => 'value', 'value' => $actions];
    }

    /**
     * @return array{type:string,value?:array<int,string>,error?:string}
     */
    private function parseStatusesAnswer(string $answer): array
    {
        $statuses = $this->parseSlugCsvOption($answer);

        if ($statuses === null) {
            return ['type' => 'error', 'error' => 'Statuses hanya boleh berisi slug yang dipisahkan koma.'];
        }

        return ['type' => 'value', 'value' => $statuses];
    }

    /**
     * @param array<string, mixed> $decision
     * @param array<int, string> $stepOrder
     */
    private function forgetSubsequentDecisionKeys(array &$decision, array $stepOrder, int $currentIndex): void
    {
        for ($offset = $currentIndex + 1; $offset < count($stepOrder); $offset++) {
            unset($decision[$stepOrder[$offset]]);
        }
    }

    private function normalizeTable(string $table): string
    {
        $table = trim($table);

        return str_contains($table, '.')
            ? (string) Str::afterLast($table, '.')
            : $table;
    }

    private function normalizeOptionalFolder(string $value): string|false|null
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return $this->parseFolderOption($value);
    }

    private function parseFolderOption(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $segments = preg_split('#/+?#', str_replace('\\', '/', $value)) ?: [];
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                return null;
            }

            $slug = Str::kebab($segment);

            if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                return null;
            }

            $normalized[] = Str::studly($slug);
        }

        return implode('/', $normalized);
    }

    /**
     * @param array<int, string> $allowed
     * @return array<int, string>|null
     */
    private function parseCsvOption(string $value, array $allowed): ?array
    {
        $value = trim($value);

        if ($value === '') {
            return $allowed;
        }

        $items = array_values(array_unique(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $value)
        ))));

        foreach ($items as $item) {
            if (! in_array($item, $allowed, true)) {
                return null;
            }
        }

        return $items;
    }

    /**
     * @return array<int, string>|null
     */
    private function parseSlugCsvOption(string $value): ?array
    {
        $value = trim($value);

        if ($value === '') {
            return [];
        }

        $items = array_values(array_unique(array_filter(array_map(
            static fn (string $item): string => strtolower(trim($item)),
            explode(',', $value)
        ))));

        foreach ($items as $item) {
            if ($item === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $item) !== 1) {
                return null;
            }
        }

        return $items;
    }

    private function normalizeOptionalParent(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
