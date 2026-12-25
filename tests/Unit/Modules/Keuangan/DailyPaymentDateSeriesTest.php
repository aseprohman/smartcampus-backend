<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Application\Queries\Analytics\DailyPaymentDateSeries;
use PHPUnit\Framework\TestCase;

final class DailyPaymentDateSeriesTest extends TestCase
{
    public function test_it_returns_a_complete_365_day_series_for_the_requested_year(): void
    {
        $series = (new DailyPaymentDateSeries)->fill(
            [
                [
                    'tanggal' => '2025-05-07',
                    'total_transaksi' => 2,
                    'total_mahasiswa' => 2,
                    'total_pembayaran' => 500000.0,
                ],
            ],
            '2025-05-06',
            '2026-05-05',
        );

        self::assertCount(365, $series);
        self::assertSame('2025-05-06', $series[0]['tanggal']);
        self::assertSame(0, $series[0]['total_transaksi']);
        self::assertSame(500000.0, $series[1]['total_pembayaran']);
        self::assertSame('2026-05-05', $series[364]['tanggal']);
    }

    public function test_it_keeps_sparse_items_when_the_range_is_not_available(): void
    {
        $items = [[
            'tanggal' => '2025-05-07',
            'total_transaksi' => 1,
            'total_mahasiswa' => 1,
            'total_pembayaran' => 100000.0,
        ]];

        self::assertSame($items, (new DailyPaymentDateSeries)->fill($items, null, null));
    }
}
