<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Application\Services\Tagihan\PembayaranBiayaAllocationService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PembayaranBiayaAllocationServiceTest extends TestCase
{
    public function test_allocates_multi_semester_payment_from_oldest_receivable(): void
    {
        $service = new PembayaranBiayaAllocationService;

        $result = $service->allocate([
            ['id' => 11, 'id_komponen_biaya' => 3, 'id_tahun_akademik' => 51, 'sisa' => 300_000],
            ['id' => 12, 'id_komponen_biaya' => 3, 'id_tahun_akademik' => 55, 'sisa' => 500_000],
        ], [
            ['id_komponen_biaya' => 3, 'jumlah_bayar' => 450_000],
        ]);

        self::assertSame([
            ['id_biaya_kuliah' => 11, 'id_komponen_biaya' => 3, 'id_tahun_akademik' => 51, 'jumlah_bayar' => 300_000],
            ['id_biaya_kuliah' => 12, 'id_komponen_biaya' => 3, 'id_tahun_akademik' => 55, 'jumlah_bayar' => 150_000],
        ], $result);
    }

    public function test_rejects_payment_above_remaining_receivable(): void
    {
        $service = new PembayaranBiayaAllocationService;

        $this->expectException(ValidationException::class);
        $service->allocate([
            ['id' => 11, 'id_komponen_biaya' => 3, 'id_tahun_akademik' => 55, 'sisa' => 100_000],
        ], [
            ['id_komponen_biaya' => 3, 'jumlah_bayar' => 100_001],
        ]);
    }
}
