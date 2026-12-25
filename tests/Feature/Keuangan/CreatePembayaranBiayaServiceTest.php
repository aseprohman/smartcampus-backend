<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Application\DTO\Tagihan\CreatePembayaranBiayaData;
use App\Modules\Keuangan\Application\Services\Tagihan\PembayaranBiayaMutationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CreatePembayaranBiayaServiceTest extends TestCase
{
    use DatabaseTransactions;

    private function createManualChannel(): int
    {
        $methodId = DB::table('m_metode_pembayaran')
            ->where('is_active', true)
            ->where('is_auto_confirm', false)
            ->whereNull('deleted_at')
            ->value('id');
        $vendorId = DB::table('m_payment_vendor')->where('is_active', true)->whereNull('deleted_at')->value('id');

        if ($methodId === null || $vendorId === null) {
            self::markTestSkipped('Master pembayaran manual tidak tersedia.');
        }

        return (int) DB::table('m_payment_channel')->insertGetId([
            'id_metode_pembayaran' => $methodId,
            'id_payment_vendor' => $vendorId,
            'display_name' => 'Manual Test Channel',
            'is_active' => true,
            'created_at' => now(),
        ]);
    }

    public function test_creates_verified_payment_and_updates_receivable_atomically(): void
    {
        $bill = DB::table('mahasiswa_biaya_kuliah')
            ->whereNull('deleted_at')
            ->whereRaw('COALESCE(sisa, tagihan - COALESCE(beasiswa, 0) - COALESCE(pembayaran, 0)) > 0')
            ->orderBy('id')
            ->first();
        if ($bill === null) {
            self::markTestSkipped('Fixture piutang tidak tersedia.');
        }

        $channelId = $this->createManualChannel();
        $beforePayment = (int) ($bill->pembayaran ?? 0);
        $beforeRemaining = (int) ($bill->sisa ?? ((int) $bill->tagihan - (int) $bill->beasiswa - $beforePayment));

        $result = app(PembayaranBiayaMutationService::class)->create(
            new CreatePembayaranBiayaData(
                mahasiswaAccountId: (int) $bill->id_mahasiswa_account,
                mode: 'single',
                tahunAkademikId: (int) $bill->id_tahun_akademik,
                tanggalBayar: now()->toDateString(),
                paymentChannelId: (int) $channelId,
                komponen: [[
                    'id_komponen_biaya' => (int) $bill->id_komponen_biaya,
                    'jumlah_bayar' => 1,
                ]],
            ),
            null,
        );

        self::assertSame(1, $result['total_bayar']);
        self::assertSame(1, $result['jumlah_transaksi']);
        $updatedBill = DB::table('mahasiswa_biaya_kuliah')->find($bill->id);
        self::assertSame($beforePayment + 1, (int) $updatedBill->pembayaran);
        self::assertSame($beforeRemaining - 1, (int) $updatedBill->sisa);
        self::assertDatabaseHas('mahasiswa_biaya_pembayaran', [
            'id' => $result['payment_ids'][0],
            'is_verified' => true,
            'transaction_id' => $result['transaction_id'],
        ]);
        self::assertDatabaseHas('mahasiswa_biaya_pembayaran_kombi', [
            'id_mahasiswa_biaya_pembayaran' => $result['payment_ids'][0],
            'id_komponen_biaya' => $bill->id_komponen_biaya,
            'jml_bayar' => 1,
        ]);
    }

    public function test_multi_semester_payment_creates_one_header_per_semester(): void
    {
        $group = DB::table('mahasiswa_biaya_kuliah as biaya')
            ->whereNull('biaya.deleted_at')
            ->whereRaw('COALESCE(biaya.sisa, biaya.tagihan - COALESCE(biaya.beasiswa, 0) - COALESCE(biaya.pembayaran, 0)) > 0')
            ->groupBy('biaya.id_mahasiswa_account', 'biaya.id_komponen_biaya')
            ->havingRaw('COUNT(DISTINCT biaya.id_tahun_akademik) > 1')
            ->first(['biaya.id_mahasiswa_account', 'biaya.id_komponen_biaya']);

        if ($group === null) {
            self::markTestSkipped('Fixture piutang multi-semester tidak tersedia.');
        }

        $bills = DB::table('mahasiswa_biaya_kuliah')
            ->where('id_mahasiswa_account', $group->id_mahasiswa_account)
            ->where('id_komponen_biaya', $group->id_komponen_biaya)
            ->whereNull('deleted_at')
            ->whereRaw('COALESCE(sisa, tagihan - COALESCE(beasiswa, 0) - COALESCE(pembayaran, 0)) > 0')
            ->orderBy('id_tahun_akademik')
            ->get()
            ->unique('id_tahun_akademik')
            ->take(2)
            ->values();
        self::assertCount(2, $bills);

        $firstRemaining = (int) ($bills[0]->sisa ?? ((int) $bills[0]->tagihan - (int) $bills[0]->beasiswa - (int) $bills[0]->pembayaran));
        $result = app(PembayaranBiayaMutationService::class)->create(
            new CreatePembayaranBiayaData(
                mahasiswaAccountId: (int) $group->id_mahasiswa_account,
                mode: 'multi',
                tahunAkademikId: null,
                tanggalBayar: now()->toDateString(),
                paymentChannelId: $this->createManualChannel(),
                komponen: [[
                    'id_komponen_biaya' => (int) $group->id_komponen_biaya,
                    'jumlah_bayar' => $firstRemaining + 1,
                ]],
            ),
            null,
        );

        self::assertSame(2, $result['jumlah_transaksi']);
        self::assertCount(2, $result['payment_ids']);
        self::assertSame(2, DB::table('mahasiswa_biaya_pembayaran')
            ->whereIn('id', $result['payment_ids'])
            ->where('transaction_id', $result['transaction_id'])
            ->distinct()
            ->count('id_tahun_akademik'));
        self::assertSame(2, DB::table('mahasiswa_biaya_pembayaran_kombi')
            ->whereIn('id_mahasiswa_biaya_pembayaran', $result['payment_ids'])
            ->count());
    }

    public function test_update_recreates_transaction_and_delete_restores_its_receivable(): void
    {
        $bill = DB::table('mahasiswa_biaya_kuliah')
            ->whereNull('deleted_at')
            ->whereRaw('COALESCE(sisa, tagihan - COALESCE(beasiswa, 0) - COALESCE(pembayaran, 0)) > 2')
            ->first();
        if ($bill === null) {
            self::markTestSkipped('Fixture piutang tidak tersedia.');
        }

        $service = app(PembayaranBiayaMutationService::class);
        $data = new CreatePembayaranBiayaData((int) $bill->id_mahasiswa_account, 'single', (int) $bill->id_tahun_akademik, now()->toDateString(), $this->createManualChannel(), [['id_komponen_biaya' => (int) $bill->id_komponen_biaya, 'jumlah_bayar' => 1]]);
        $created = $service->create($data, null);
        $updated = $service->update($created['transaction_id'], $data, null, 'Koreksi nominal pembayaran.');

        self::assertSame($created['transaction_id'], $updated['transaction_id']);
        self::assertSoftDeleted('mahasiswa_biaya_pembayaran', ['id' => $created['payment_ids'][0]]);
        self::assertDatabaseHas('mahasiswa_biaya_pembayaran', ['id' => $updated['payment_ids'][0], 'transaction_id' => $created['transaction_id']]);

        $service->delete($updated['payment_ids'][0], 'Pembayaran dibatalkan.');
        $restoredBill = DB::table('mahasiswa_biaya_kuliah')->find($bill->id);
        self::assertSame((int) ($bill->pembayaran ?? 0), (int) $restoredBill->pembayaran);
    }
}
