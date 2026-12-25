<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class BulkSaveKelasNilaiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, MahasiswaNilaiMatkul>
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
                $peserta = DB::table('krs_mahasiswa_matkul as kmm')
                    ->join('krs_mahasiswa as km', 'km.id', '=', 'kmm.id_krs_mahasiswa')
                    ->where('kmm.id', $item['id_krs_mahasiswa_matkul'])
                    ->where('kmm.id_jadwal_kelas_matkul', $kelas->id)
                    ->whereNull('kmm.deleted_at')
                    ->whereNull('km.deleted_at')
                    ->select(['kmm.id', 'km.id_mahasiswa'])
                    ->first();

                if ($peserta === null) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id_krs_mahasiswa_matkul" => 'Mahasiswa bukan peserta kelas yang dipilih.',
                    ]);
                }

                $nilai = MahasiswaNilaiMatkul::withTrashed()
                    ->where('id_krs_mahasiswa_matkul', $peserta->id)
                    ->orderByDesc('id')
                    ->first();

                if (! $nilai instanceof MahasiswaNilaiMatkul) {
                    $nilai = new MahasiswaNilaiMatkul([
                        'id_krs_mahasiswa_matkul' => $peserta->id,
                    ]);
                } elseif ($nilai->trashed()) {
                    $nilai->restore();
                }

                $nilai->fill([
                    'id_mahasiswa' => $peserta->id_mahasiswa,
                    'id_tahun_akademik' => $kelas->id_tahun_akademik,
                    'id_matkul' => $kelas->id_matkul,
                    'semester' => $kelas->semester,
                    'bobot' => $nilai->exists ? $nilai->bobot : 0,
                    'grade' => $nilai->exists ? $nilai->grade : '',
                ]);

                foreach (['nilai', 'bobot', 'grade', 'is_lulus', 'is_publish', 'is_final'] as $field) {
                    if (array_key_exists($field, $item)) {
                        $nilai->{$field} = match ($field) {
                            'bobot' => $item[$field] ?? 0,
                            'grade' => $item[$field] ?? '',
                            default => $item[$field],
                        };
                    }
                }

                $nilai->saveOrFail();
                $saved[] = $nilai->refresh();
            }

            return $saved;
        });

        $this->audit?->log(
            action: 'akademik.penilaian.kelas.nilai.bulk_saved',
            actorId: $actorId,
            entityType: 'jadwal_kelas_matkul',
            entityId: (string) $kelas->getKey(),
            after: [
                'jumlah_mahasiswa' => count($saved),
                'id_mahasiswa_nilai_matkul' => array_map(
                    static fn (MahasiswaNilaiMatkul $nilai): int => (int) $nilai->getKey(),
                    $saved,
                ),
            ],
            summary: 'Nilai kelas mahasiswa disimpan secara bulk',
        );

        return $saved;
    }
}
