<?php

namespace App\Core\Application\Support\Scaffolding;

use RuntimeException;

final class MissingRelatedModelException extends RuntimeException
{
    public function __construct(
        public readonly string $sourceTable,
        public readonly string $relationName,
        public readonly string $foreignTable,
    ) {
        parent::__construct(sprintf(
            'Relasi [%s] pada tabel [%s] mengarah ke tabel [%s], tetapi model Eloquent target belum ditemukan.',
            $relationName,
            $sourceTable,
            $foreignTable,
        ));
    }
}
