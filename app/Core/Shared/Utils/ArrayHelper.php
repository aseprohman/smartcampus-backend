<?php

namespace App\Core\Shared\Utils;

final class ArrayHelper
{
    public static function onlyNotNull(array $data): array
    {
        return array_filter($data, static fn (mixed $value): bool => $value !== null);
    }

    public static function removeEmptyStrings(array $data): array
    {
        return array_filter($data, static fn (mixed $value): bool => $value !== '');
    }

    public static function toSnakeCaseKeys(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $snakeKey = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', (string) $key));
            $result[$snakeKey] = is_array($value) ? self::toSnakeCaseKeys($value) : $value;
        }

        return $result;
    }
}
