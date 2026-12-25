<?php

namespace Tests\Feature\Keuangan;

use App\Modules\Keuangan\Application\Queries\Tagihan\GetPembayaranBiayaFormQuery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PembayaranBiayaFormQueryTest extends TestCase
{
    public function test_student_combo_searches_by_nim_and_name(): void
    {
        $student = $this->studentWithReceivable();
        $query = app(GetPembayaranBiayaFormQuery::class);

        foreach ([$student->nim, mb_strtolower((string) $student->nama)] as $search) {
            $ids = collect($query->students(['search' => $search, 'per_page' => 30, 'page' => 1])->items())
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id);

            self::assertTrue($ids->contains((int) $student->id));
        }
    }

    public function test_student_combo_detail_resolves_a_student_by_id(): void
    {
        $student = $this->studentWithReceivable();
        $result = app(GetPembayaranBiayaFormQuery::class)->student((int) $student->id);

        self::assertNotNull($result);
        self::assertSame((int) $student->id, $result['id']);
        self::assertSame((string) $student->nim, $result['nim']);
        self::assertNotSame('', $result['label']);
    }

    public function test_semester_options_span_student_intake_through_active_period(): void
    {
        $student = $this->studentWithReceivable();
        $activePeriodId = (int) DB::table('m_tahun_akademik')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->value('id');

        $result = app(GetPembayaranBiayaFormQuery::class)->receivables([
            'id_mahasiswa_account' => $student->id,
            'mode' => 'single',
            'id_tahun_akademik' => $activePeriodId,
        ]);
        $semesterIds = collect($result['semesters'])->pluck('id')->map(static fn (mixed $id): int => (int) $id);

        self::assertTrue($semesterIds->contains((int) $student->id_periode_masuk));
        self::assertTrue($semesterIds->contains($activePeriodId));
    }

    public function test_transaction_components_keep_the_original_billed_amount(): void
    {
        $header = DB::table('mahasiswa_biaya_pembayaran as pembayaran')
            ->join('mahasiswa_biaya_pembayaran_kombi as detail', 'detail.id_mahasiswa_biaya_pembayaran', '=', 'pembayaran.id')
            ->whereNull('pembayaran.deleted_at')
            ->whereNull('detail.deleted_at')
            ->whereNotNull('pembayaran.transaction_id')
            ->orderBy('pembayaran.id')
            ->first(['pembayaran.transaction_id', 'detail.id_komponen_biaya']);

        if ($header === null) {
            self::markTestSkipped('Fixture transaksi pembayaran tidak tersedia.');
        }

        $transaction = app(GetPembayaranBiayaFormQuery::class)->transaction((string) $header->transaction_id);
        self::assertNotNull($transaction);

        $component = collect($transaction['components'])
            ->firstWhere('id_komponen_biaya', (int) $header->id_komponen_biaya);
        self::assertNotNull($component);
        self::assertGreaterThan(0, $component['tagihan']);
    }

    private function studentWithReceivable(): object
    {
        $student = DB::table('mahasiswa_account as mahasiswa')
            ->join('m_tahun_akademik as periode_masuk', 'periode_masuk.id', '=', 'mahasiswa.id_periode_masuk')
            ->whereNull('mahasiswa.deleted_at')
            ->whereNull('periode_masuk.deleted_at')
            ->whereIn('periode_masuk.jenis', ['GANJIL', 'GENAP'])
            ->whereExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('mahasiswa_biaya_kuliah as biaya')
                ->whereColumn('biaya.id_mahasiswa_account', 'mahasiswa.id')
                ->whereNull('biaya.deleted_at')
                ->whereRaw('COALESCE(biaya.sisa, biaya.tagihan - COALESCE(biaya.beasiswa, 0) - COALESCE(biaya.pembayaran, 0)) > 0'))
            ->first(['mahasiswa.id', 'mahasiswa.nim', 'mahasiswa.nama', 'mahasiswa.id_periode_masuk']);

        if ($student === null) {
            self::markTestSkipped('Fixture mahasiswa dengan piutang tidak tersedia.');
        }

        return $student;
    }
}
