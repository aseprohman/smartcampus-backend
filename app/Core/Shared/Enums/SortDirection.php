<?php

namespace App\Core\Shared\Enums;

enum SortDirection: string
{
    case ASC = 'asc';
    case DESC = 'desc';

    public static function fromNullable(?string $value): self
    {
        return strtolower((string) $value) === self::ASC->value ? self::ASC : self::DESC;
    }
}
