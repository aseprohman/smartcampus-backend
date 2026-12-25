<?php

namespace App\Core\Application\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class DateTimeHelper
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }

    public static function toIso8601(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        return CarbonImmutable::parse($value)->toIso8601String();
    }

    public static function toDateString(DateTimeInterface|string|null $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return CarbonImmutable::parse($value)->toDateString();
    }
}
