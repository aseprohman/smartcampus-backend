<?php

namespace App\Core\Application\Support\Holidays;

interface IndonesianHolidayProviderInterface
{
    /** @return list<IndonesianHoliday> */
    public function forYear(int $year): array;
}
