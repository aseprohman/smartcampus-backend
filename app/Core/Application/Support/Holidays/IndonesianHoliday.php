<?php

namespace App\Core\Application\Support\Holidays;

final readonly class IndonesianHoliday
{
    public function __construct(
        public string $date,
        public string $name,
        public string $type,
    ) {}
}
