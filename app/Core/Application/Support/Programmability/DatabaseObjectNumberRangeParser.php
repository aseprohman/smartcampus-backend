<?php

namespace App\Core\Application\Support\Programmability;

use RuntimeException;

final class DatabaseObjectNumberRangeParser
{
    /**
     * @return array<int, int>
     */
    public function parse(string $value): array
    {
        $value = trim($value);

        if ($value === '') {
            throw new RuntimeException('Option --numbers wajib diisi minimal satu nomor.');
        }

        $numbers = [];

        foreach (explode(',', $value) as $segment) {
            $segment = trim($segment);

            if ($segment === '') {
                continue;
            }

            if (preg_match('/^\d+$/', $segment) === 1) {
                $numbers[] = (int) $segment;

                continue;
            }

            if (preg_match('/^(?<start>\d+)\s*-\s*(?<end>\d+)$/', $segment, $matches) === 1) {
                $start = (int) $matches['start'];
                $end = (int) $matches['end'];

                if ($start > $end) {
                    throw new RuntimeException(sprintf('Range nomor [%s] tidak valid.', $segment));
                }

                foreach (range($start, $end) as $number) {
                    $numbers[] = $number;
                }

                continue;
            }

            throw new RuntimeException(sprintf('Format nomor [%s] tidak valid.', $segment));
        }

        $numbers = array_values(array_unique($numbers));
        sort($numbers);

        if ($numbers === []) {
            throw new RuntimeException('Option --numbers wajib diisi minimal satu nomor.');
        }

        return $numbers;
    }
}
