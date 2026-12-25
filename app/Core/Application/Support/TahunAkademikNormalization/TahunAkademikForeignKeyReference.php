<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

final readonly class TahunAkademikForeignKeyReference
{
    public function __construct(
        public string $schemaName,
        public string $tableName,
        public string $columnName,
    ) {}
}
