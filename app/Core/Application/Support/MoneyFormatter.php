<?php

namespace App\Core\Application\Support;

final class MoneyFormatter
{
    public static function format(
        int $amountMinor,
        string $currency = 'IDR',
        string $locale = 'id_ID'
    ): string {
        $amountMajor = $amountMinor / 100;

        if (! class_exists(\NumberFormatter::class)) {
            return $currency . ' ' . number_format($amountMajor, 2);
        }

        $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);

        return $formatter->formatCurrency($amountMajor, $currency);
    }
}
