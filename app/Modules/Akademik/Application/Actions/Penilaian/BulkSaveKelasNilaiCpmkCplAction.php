<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiCpmkCpl;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class BulkSaveKelasNilaiCpmkCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, MahasiswaNilaiCpmkCpl>
     */
    public function execute(int $jadwalKelasMatkulId, array $items, ?string $actorId = null): array
    {
        $kelas = JadwalKelasMatkul::query()->find($jadwalKelasMatkulId);

        if (! $kelas instanceof JadwalKelasMatkul) {
            throw (new ModelNotFoundException())->setModel(JadwalKelasMatkul::class, [$jadwalKelasMatkulId]);
        }

        $saved = $this->transactions->run(function () use ($kelas, $items): array {
            $saved = [];

            foreach ($items as $index => $item) {
                $isPeserta = DB::table('krs_mahasiswa_matkul as kmm')
                    ->join('krs_mahasiswa as km', 'km.id', '=', 'kmm.id_krs_mahasiswa')
                    ->where('kmm.id_jadwal_kelas_matkul', $kelas->id)
                    ->where('km.id_mahasiswa', $item['id_mahasiswa'])
                    ->whereNull('kmm.deleted_at')
                    ->whereNull('km.deleted_at')
                    ->exists();

                $mappingBelongsToMatkul = DB::table('obe_cpmk_cpl as occ')
                    ->join('obe_cpmk as cpmk', 'cpmk.id', '=', 'occ.id_obe_cpmk')
                    ->join('m_kurikulum_matkul as mkm', 'mkm.id', '=', 'cpmk.id_kurikulum_matkul')
                    ->where('occ.id', $item['id_obe_cpmk_cpl'])
                    ->where('mkm.id_matkul', $kelas->id_matkul)
                    ->whereNull('cpmk.deleted_at')
                    ->whereNull('mkm.deleted_at')
                    ->exists();

                if (! $isPeserta || ! $mappingBelongsToMatkul) {
                    throw ValidationException::withMessages([
                        "items.{$index}" => 'Mahasiswa atau relasi CPMK-CPL tidak sesuai dengan kelas yang dipilih.',
                    ]);
                }

                $nilai = MahasiswaNilaiCpmkCpl::withTrashed()->firstOrNew([
                    'id_mahasiswa' => $item['id_mahasiswa'],
                    'id_tahun_akademik' => $kelas->id_tahun_akademik,
                    'id_matkul' => $kelas->id_matkul,
                    'id_obe_cpmk_cpl' => $item['id_obe_cpmk_cpl'],
                    'id_obe_sub_cpmk' => null,
                ]);

                if ($nilai->trashed()) {
                    $nilai->restore();
                }

                $nilai->nilai = $item['nilai'];
                if (array_key_exists('is_final', $item)) {
                    $nilai->is_final = $item['is_final'];
                }

                $nilai->saveOrFail();
                $saved[] = $nilai->refresh();
            }

            return $saved;
        });

        $this->audit?->log(
            action: 'akademik.penilaian.kelas.nilai_cpmk_cpl.bulk_saved',
            actorId: $actorId,
            entityType: 'jadwal_kelas_matkul',
            entityId: (string) $kelas->getKey(),
            after: [
                'jumlah_detail' => count($saved),
                'jumlah_mahasiswa' => count(array_unique(array_map(
                    static fn (MahasiswaNilaiCpmkCpl $nilai): int => (int) $nilai->id_mahasiswa,
                    $saved,
                ))),
            ],
            summary: 'Detail nilai CPMK-CPL mahasiswa disimpan secara bulk',
        );

        return $saved;
    }
}
