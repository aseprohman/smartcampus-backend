<?php

namespace App\Core\Application\Support\DataCopy;

final class CopyMahasiswaResult
{
    /**
     * @var array<string, array{source_rows:int, upserted_rows:int, skipped_rows:int, sequence_value:int|null}>
     */
    public array $tableStats = [];

    /**
     * @var array<string, int>
     */
    public array $skipBreakdown = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sampleSkips = [];

    public function addSourceRows(string $table, int $count): void
    {
        $this->ensureTable($table);
        $this->tableStats[$table]['source_rows'] = $count;
    }

    public function addUpsertedRows(string $table, int $count): void
    {
        $this->ensureTable($table);
        $this->tableStats[$table]['upserted_rows'] += $count;
    }

    public function addSkippedRow(string $table, string $reason, array $row): void
    {
        $this->ensureTable($table);
        $this->tableStats[$table]['skipped_rows']++;
        $this->skipBreakdown[$reason] = ($this->skipBreakdown[$reason] ?? 0) + 1;

        if (count($this->sampleSkips) < 20) {
            $this->sampleSkips[] = [
                'table' => $table,
                'id' => $row['id'] ?? null,
                'reason' => $reason,
            ];
        }
    }

    public function setSequenceValue(string $table, ?int $value): void
    {
        $this->ensureTable($table);
        $this->tableStats[$table]['sequence_value'] = $value;
    }

    private function ensureTable(string $table): void
    {
        $this->tableStats[$table] ??= [
            'source_rows' => 0,
            'upserted_rows' => 0,
            'skipped_rows' => 0,
            'sequence_value' => null,
        ];
    }
}
