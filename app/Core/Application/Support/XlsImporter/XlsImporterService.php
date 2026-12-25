<?php

namespace App\Core\Application\Support\XlsImporter;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Domain\Contracts\XlsImporter\SpreadsheetReaderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class XlsImporterService
{
    private const ALLOWED_EXTENSIONS = ['xls', 'xlsx'];

    public function __construct(
        private readonly TransactionManagerInterface $transactionManager,
        private readonly SpreadsheetReaderInterface $reader,
    ) {}

    public function import(XlsImportRequest $request): XlsImportResult
    {
        $filename = $this->resolveFilename($request->filename);
        $mapping = $this->normalizeMapping($request->mapping);

        $this->assertValidFile($filename);
        $this->assertTablesExist($mapping['tables']);

        $dataset = $this->reader->read($filename, $mapping['sheet'], $mapping['header_row']);

        $this->assertRequiredColumnsExist($dataset->headers, $mapping['required_columns']);

        $summary = [
            'total_rows' => count($dataset->rows),
            'successful_rows' => 0,
            'failed_rows' => 0,
            'skipped_rows' => 0,
            'inserted_rows' => 0,
            'table_insert_counts' => [],
        ];

        $failures = [];

        foreach ($dataset->rows as $row) {
            if ($this->isRowEmpty($row->data)) {
                $summary['skipped_rows']++;

                continue;
            }

            try {
                $insertedTables = $this->transactionManager->run(function () use ($mapping, $row): array {
                    $context = ['inserted' => []];
                    $insertedTables = [];

                    foreach ($mapping['tables'] as $tableMapping) {
                        $payload = $this->buildInsertPayload($tableMapping, $row, $context);

                        if ($payload === [] && $tableMapping['skip_when_empty']) {
                            continue;
                        }

                        if ($payload === []) {
                            throw new RuntimeException(sprintf(
                                'Row %d menghasilkan payload kosong untuk tabel [%s].',
                                $row->rowNumber,
                                $tableMapping['table'],
                            ));
                        }

                        $alias = $tableMapping['alias'];

                        if ($tableMapping['capture_id']) {
                            $insertedId = DB::table($tableMapping['table'])->insertGetId($payload, $tableMapping['id_column']);
                            $context['inserted'][$alias] = array_merge($payload, [
                                $tableMapping['id_column'] => $insertedId,
                            ]);
                        } else {
                            DB::table($tableMapping['table'])->insert($payload);
                        }

                        $insertedTables[] = $tableMapping['table'];
                    }

                    return $insertedTables;
                });

                $summary['successful_rows']++;
                $summary['inserted_rows'] += count($insertedTables);

                foreach ($insertedTables as $tableName) {
                    $summary['table_insert_counts'][$tableName] = ($summary['table_insert_counts'][$tableName] ?? 0) + 1;
                }
            } catch (Throwable $throwable) {
                $summary['failed_rows']++;

                $failure = new XlsImportFailure(
                    rowNumber: $row->rowNumber,
                    error: $throwable->getMessage(),
                    row: $row->data,
                );

                $failures[] = $failure;

                Log::warning('XLS importer row failed.', [
                    'filename' => $filename,
                    'row_number' => $row->rowNumber,
                    'row' => $row->data,
                    'error' => $throwable->getMessage(),
                ]);
            }
        }

        Log::info('XLS importer completed.', [
            'filename' => $filename,
            'total_rows' => $summary['total_rows'],
            'successful_rows' => $summary['successful_rows'],
            'failed_rows' => $summary['failed_rows'],
            'skipped_rows' => $summary['skipped_rows'],
            'inserted_rows' => $summary['inserted_rows'],
            'table_insert_counts' => $summary['table_insert_counts'],
        ]);

        return new XlsImportResult(
            filename: $filename,
            totalRows: $summary['total_rows'],
            successfulRows: $summary['successful_rows'],
            failedRows: $summary['failed_rows'],
            skippedRows: $summary['skipped_rows'],
            insertedRows: $summary['inserted_rows'],
            tableInsertCounts: $summary['table_insert_counts'],
            failures: $failures,
        );
    }

    private function resolveFilename(string $filename): string
    {
        $trimmed = trim($filename);

        if ($trimmed === '') {
            throw new RuntimeException('Filename XLS wajib diisi.');
        }

        if (str_starts_with($trimmed, DIRECTORY_SEPARATOR)) {
            return $trimmed;
        }

        return base_path($trimmed);
    }

    private function assertValidFile(string $filename): void
    {
        if (! is_file($filename)) {
            throw new RuntimeException(sprintf('File XLS [%s] tidak ditemukan.', $filename));
        }

        if (! is_readable($filename)) {
            throw new RuntimeException(sprintf('File XLS [%s] tidak dapat dibaca.', $filename));
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException(sprintf(
                'File [%s] harus berformat xls atau xlsx.',
                $filename,
            ));
        }
    }

    /**
     * @param array<string, mixed> $mapping
     * @return array{
     *     sheet:?string,
     *     header_row:int,
     *     required_columns:list<string>,
     *     tables:list<array{
     *         table:string,
     *         alias:string,
     *         id_column:string,
     *         capture_id:bool,
     *         skip_when_empty:bool,
     *         fields:array<string, mixed>
     *     }>
     * }
     */
    private function normalizeMapping(array $mapping): array
    {
        if (isset($mapping['table'], $mapping['fields']) && ! isset($mapping['tables'])) {
            $mapping['tables'] = [[
                'table' => $mapping['table'],
                'alias' => $mapping['alias'] ?? $mapping['table'],
                'fields' => $mapping['fields'],
            ]];
        }

        $tables = $mapping['tables'] ?? null;

        if (! is_array($tables) || $tables === []) {
            throw new RuntimeException('Mapping wajib memiliki key [tables] berisi minimal satu konfigurasi tabel.');
        }

        $contextAliases = $this->collectContextAliases($tables);
        $normalizedTables = [];
        $requiredColumns = [];
        $seenAliases = [];

        foreach ($tables as $index => $tableMapping) {
            if (! is_array($tableMapping)) {
                throw new RuntimeException(sprintf('Konfigurasi tables[%d] harus berbentuk object/array.', $index));
            }

            $tableName = trim((string) ($tableMapping['table'] ?? ''));

            if ($tableName === '' || ! $this->isValidTableIdentifier($tableName)) {
                throw new RuntimeException(sprintf('Konfigurasi tables[%d].table tidak valid.', $index));
            }

            $alias = trim((string) ($tableMapping['alias'] ?? Str::afterLast($tableName, '.')));

            if ($alias === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $alias)) {
                throw new RuntimeException(sprintf('Konfigurasi tables[%d].alias tidak valid.', $index));
            }

            if (isset($seenAliases[$alias])) {
                throw new RuntimeException(sprintf('Alias tabel [%s] dipakai lebih dari sekali pada mapping.', $alias));
            }

            $seenAliases[$alias] = true;

            $fields = $tableMapping['fields'] ?? null;

            if (! is_array($fields) || $fields === []) {
                throw new RuntimeException(sprintf('Konfigurasi tables[%d].fields wajib diisi.', $index));
            }

            foreach ($fields as $fieldName => $definition) {
                if (! is_string($fieldName) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $fieldName)) {
                    throw new RuntimeException(sprintf('Nama field target pada tables[%d].fields tidak valid.', $index));
                }

                $requiredColumns = array_merge(
                    $requiredColumns,
                    $this->collectColumnReferences($definition, sprintf('tables[%d].fields.%s', $index, $fieldName)),
                );
            }

            $idColumn = trim((string) ($tableMapping['id_column'] ?? 'id'));

            if ($idColumn === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $idColumn)) {
                throw new RuntimeException(sprintf('Konfigurasi tables[%d].id_column tidak valid.', $index));
            }

            $normalizedTables[] = [
                'table' => $tableName,
                'alias' => $alias,
                'id_column' => $idColumn,
                'capture_id' => (bool) ($tableMapping['capture_id'] ?? isset($contextAliases[$alias])),
                'skip_when_empty' => (bool) ($tableMapping['skip_when_empty'] ?? false),
                'fields' => $fields,
            ];
        }

        $headerRow = (int) ($mapping['header_row'] ?? 1);

        if ($headerRow < 1) {
            throw new RuntimeException('Mapping header_row harus bernilai minimal 1.');
        }

        $sheet = isset($mapping['sheet']) ? trim((string) $mapping['sheet']) : null;

        return [
            'sheet' => $sheet === '' ? null : $sheet,
            'header_row' => $headerRow,
            'required_columns' => array_values(array_unique($requiredColumns)),
            'tables' => $normalizedTables,
        ];
    }

    /**
     * @param list<mixed> $tables
     * @return array<string, true>
     */
    private function collectContextAliases(array $tables): array
    {
        $aliases = [];

        foreach ($tables as $tableMapping) {
            if (! is_array($tableMapping)) {
                continue;
            }

            foreach (($tableMapping['fields'] ?? []) as $definition) {
                foreach ($this->collectContextReferences($definition) as $reference) {
                    [$alias] = explode('.', $reference, 2);
                    $aliases[$alias] = true;
                }
            }
        }

        return $aliases;
    }

    /**
     * @param mixed $definition
     * @return list<string>
     */
    private function collectContextReferences(mixed $definition): array
    {
        if (is_array($definition) && isset($definition['context'])) {
            return [(string) $definition['context']];
        }

        if (is_array($definition) && isset($definition['lookup']) && is_array($definition['lookup'])) {
            $references = [];

            foreach (($definition['lookup']['filters'] ?? []) as $filterDefinition) {
                $references = array_merge($references, $this->collectContextReferences($filterDefinition));
            }

            return $references;
        }

        return [];
    }

    /**
     * @param mixed $definition
     * @return list<string>
     */
    private function collectColumnReferences(mixed $definition, string $path): array
    {
        if (is_string($definition)) {
            return [trim($definition)];
        }

        if (is_array($definition) && isset($definition['column'])) {
            $column = trim((string) $definition['column']);

            if ($column === '') {
                throw new RuntimeException(sprintf('Mapping [%s] memiliki column kosong.', $path));
            }

            return [$column];
        }

        if (is_array($definition) && isset($definition['lookup'])) {
            $lookup = $definition['lookup'];

            if (! is_array($lookup)) {
                throw new RuntimeException(sprintf('Mapping [%s].lookup harus berbentuk object/array.', $path));
            }

            $table = trim((string) ($lookup['table'] ?? ''));
            $valueField = trim((string) ($lookup['value_field'] ?? 'id'));

            if ($table === '' || ! $this->isValidTableIdentifier($table)) {
                throw new RuntimeException(sprintf('Lookup [%s].table tidak valid.', $path));
            }

            if ($valueField === '' || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $valueField)) {
                throw new RuntimeException(sprintf('Lookup [%s].value_field tidak valid.', $path));
            }

            $filters = $lookup['filters'] ?? null;

            if (! is_array($filters) || $filters === []) {
                throw new RuntimeException(sprintf('Lookup [%s].filters wajib diisi.', $path));
            }

            $columns = [];

            foreach ($filters as $columnName => $filterDefinition) {
                if (! is_string($columnName) || ! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $columnName)) {
                    throw new RuntimeException(sprintf('Lookup filter [%s] tidak valid.', $path));
                }

                $columns = array_merge(
                    $columns,
                    $this->collectColumnReferences($filterDefinition, sprintf('%s.lookup.filters.%s', $path, $columnName)),
                );
            }

            return $columns;
        }

        if (is_array($definition) && isset($definition['context'])) {
            $context = trim((string) $definition['context']);

            if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*\.[A-Za-z_][A-Za-z0-9_]*$/', $context)) {
                throw new RuntimeException(sprintf('Mapping [%s].context tidak valid.', $path));
            }

            return [];
        }

        if (is_array($definition) && array_key_exists('value', $definition)) {
            return [];
        }

        if (is_int($definition) || is_float($definition) || is_bool($definition) || $definition === null) {
            return [];
        }

        throw new RuntimeException(sprintf(
            'Mapping [%s] harus berupa string kolom, literal, atau object dengan key column/value/context/lookup.',
            $path,
        ));
    }

    /**
     * @param list<string> $headers
     * @param list<string> $requiredColumns
     */
    private function assertRequiredColumnsExist(array $headers, array $requiredColumns): void
    {
        $availableHeaders = array_fill_keys($headers, true);
        $missingColumns = [];

        foreach ($requiredColumns as $columnName) {
            if ($columnName === '') {
                continue;
            }

            if (! isset($availableHeaders[$columnName])) {
                $missingColumns[] = $columnName;
            }
        }

        if ($missingColumns !== []) {
            throw new RuntimeException(sprintf(
                'Kolom XLS berikut tidak ditemukan pada header: %s',
                implode(', ', $missingColumns),
            ));
        }
    }

    /**
     * @param list<array<string, mixed>> $tables
     */
    private function assertTablesExist(array $tables): void
    {
        foreach ($tables as $tableMapping) {
            $tableName = $tableMapping['table'];

            if (! $this->tableExists($tableName)) {
                throw new RuntimeException(sprintf('Tabel target [%s] tidak ditemukan.', $tableName));
            }

            foreach ($tableMapping['fields'] as $definition) {
                $this->assertLookupTablesExist($definition);
            }
        }
    }

    private function assertLookupTablesExist(mixed $definition): void
    {
        if (! is_array($definition) || ! isset($definition['lookup']) || ! is_array($definition['lookup'])) {
            return;
        }

        $lookupTable = (string) ($definition['lookup']['table'] ?? '');

        if ($lookupTable === '' || ! $this->tableExists($lookupTable)) {
            throw new RuntimeException(sprintf('Tabel lookup [%s] tidak ditemukan.', $lookupTable));
        }

        foreach (($definition['lookup']['filters'] ?? []) as $filterDefinition) {
            $this->assertLookupTablesExist($filterDefinition);
        }
    }

    private function tableExists(string $tableName): bool
    {
        if (Schema::hasTable($tableName)) {
            return true;
        }

        if (str_contains($tableName, '.')) {
            return Schema::hasTable(Str::afterLast($tableName, '.'));
        }

        return false;
    }

    /**
     * @param array{
     *     table:string,
     *     alias:string,
     *     id_column:string,
     *     capture_id:bool,
     *     skip_when_empty:bool,
     *     fields:array<string, mixed>
     * } $tableMapping
     * @param array{inserted:array<string, array<string, mixed>>} $context
     * @return array<string, mixed>
     */
    private function buildInsertPayload(array $tableMapping, SpreadsheetRow $row, array $context): array
    {
        $payload = [];

        foreach ($tableMapping['fields'] as $fieldName => $definition) {
            $payload[$fieldName] = $this->resolveValue($definition, $row, $context);
        }

        return $payload;
    }

    /**
     * @param array{inserted:array<string, array<string, mixed>>} $context
     */
    private function resolveValue(mixed $definition, SpreadsheetRow $row, array $context): mixed
    {
        $cast = is_array($definition) ? ($definition['cast'] ?? null) : null;

        if (is_string($definition)) {
            return $this->castValue($this->rowValue($row, $definition), $cast);
        }

        if (is_int($definition) || is_float($definition) || is_bool($definition) || $definition === null) {
            return $definition;
        }

        if (! is_array($definition)) {
            throw new RuntimeException(sprintf('Row %d memiliki definisi mapping yang tidak didukung.', $row->rowNumber));
        }

        if (array_key_exists('column', $definition)) {
            return $this->castValue($this->rowValue($row, (string) $definition['column']), $cast);
        }

        if (array_key_exists('value', $definition)) {
            return $this->castValue($definition['value'], $cast);
        }

        if (array_key_exists('context', $definition)) {
            return $this->castValue($this->contextValue((string) $definition['context'], $context, $row), $cast);
        }

        if (array_key_exists('lookup', $definition)) {
            return $this->castValue($this->resolveLookup($definition['lookup'], $row, $context), $cast);
        }

        throw new RuntimeException(sprintf('Row %d memiliki definisi mapping tanpa key yang dikenali.', $row->rowNumber));
    }

    private function rowValue(SpreadsheetRow $row, string $columnName): mixed
    {
        $trimmed = trim($columnName);

        if (! array_key_exists($trimmed, $row->data)) {
            throw new RuntimeException(sprintf(
                'Row %d tidak memiliki kolom [%s] pada data yang dibaca.',
                $row->rowNumber,
                $trimmed,
            ));
        }

        return $this->normalizeScalar($row->data[$trimmed]);
    }

    /**
     * @param array{inserted:array<string, array<string, mixed>>} $context
     */
    private function contextValue(string $reference, array $context, SpreadsheetRow $row): mixed
    {
        [$alias, $field] = explode('.', $reference, 2);
        $values = $context['inserted'][$alias] ?? null;

        if (! is_array($values) || ! array_key_exists($field, $values)) {
            throw new RuntimeException(sprintf(
                'Row %d tidak menemukan context [%s].',
                $row->rowNumber,
                $reference,
            ));
        }

        return $values[$field];
    }

    /**
     * @param array<string, mixed> $lookup
     * @param array{inserted:array<string, array<string, mixed>>} $context
     */
    private function resolveLookup(array $lookup, SpreadsheetRow $row, array $context): mixed
    {
        $table = (string) ($lookup['table'] ?? '');
        $valueField = (string) ($lookup['value_field'] ?? 'id');
        $filters = $lookup['filters'] ?? [];

        $query = DB::table($table);

        foreach ($filters as $columnName => $filterDefinition) {
            $query->where($columnName, $this->resolveValue($filterDefinition, $row, $context));
        }

        $result = $query->first([$valueField]);

        if ($result === null) {
            if ((bool) ($lookup['optional'] ?? false)) {
                return null;
            }

            throw new RuntimeException(sprintf(
                'Lookup ke tabel [%s] gagal pada row %d.',
                $table,
                $row->rowNumber,
            ));
        }

        return $result->{$valueField};
    }

    private function castValue(mixed $value, mixed $cast): mixed
    {
        if ($value === null || $cast === null) {
            return $value;
        }

        return match ($cast) {
            'int', 'integer' => (int) $value,
            'float', 'double' => (float) $value,
            'bool', 'boolean' => $this->toBoolean($value),
            'string' => (string) $value,
            default => throw new RuntimeException(sprintf('Cast [%s] tidak didukung pada mapping importer.', (string) $cast)),
        };
    }

    private function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'y'], true);
    }

    private function normalizeScalar(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->normalizeScalar($value) !== null) {
                return false;
            }
        }

        return true;
    }

    private function isValidTableIdentifier(string $tableName): bool
    {
        return (bool) preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)*$/', $tableName);
    }
}
