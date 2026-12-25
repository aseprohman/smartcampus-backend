<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\KRS\BulkRegisterKrsData;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final readonly class BulkRegisterKrsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    public function execute(BulkRegisterKrsData $data, ?string $actorId = null): Collection
    {
        $mahasiswa = Mahasiswa::query()->whereIn('id', $data->mahasiswaIds)->get()->keyBy('id');
        $jadwal = JadwalKelasMatkul::query()
            ->whereIn('id', $data->jadwalKelasMatkulIds)
            ->get()
            ->keyBy('id');

        if ($mahasiswa->count() !== count($data->mahasiswaIds)) {
            throw ValidationException::withMessages([
                'id_mahasiswa' => 'Sebagian mahasiswa tidak tersedia.',
            ]);
        }

        if ($jadwal->count() !== count($data->jadwalKelasMatkulIds)) {
            throw ValidationException::withMessages([
                'id_jadwal_kelas_matkul' => 'Sebagian jadwal kelas mata kuliah tidak tersedia.',
            ]);
        }

        $tahunAkademikIds = $jadwal->pluck('id_tahun_akademik')->filter()->unique()->values();
        if ($tahunAkademikIds->count() !== 1) {
            throw ValidationException::withMessages([
                'id_jadwal_kelas_matkul' => 'Semua jadwal harus berasal dari satu tahun akademik yang sama.',
            ]);
        }

        $tahunAkademikId = (int) $tahunAkademikIds->first();

        $records = $this->transactions->run(function () use ($jadwal, $mahasiswa, $tahunAkademikId): Collection {
            $result = new Collection();

            foreach ($mahasiswa as $student) {
                $register = KrsMahasiswa::withTrashed()->firstOrNew([
                    'id_mahasiswa' => $student->id,
                    'id_tahun_akademik' => $tahunAkademikId,
                ]);
                if ($register->trashed()) {
                    $register->restore();
                }
                $register->fill([
                    'id_prodi' => $student->id_prodi,
                    // Bulk entry initiated by an operator is an approved KRS.
                    // This also upgrades an existing draft instead of leaving
                    // the parent record inconsistent with its new subjects.
                    'is_approve' => true,
                    'status' => 'approve',
                    'tgl_approve' => now(),
                ])->saveOrFail();

                foreach ($jadwal as $schedule) {
                    $item = KrsMahasiswaMatkul::withTrashed()->firstOrNew([
                        'id_krs_mahasiswa' => $register->id,
                        'id_jadwal_kelas_matkul' => $schedule->id,
                    ]);
                    if ($item->trashed()) {
                        $item->restore();
                    }
                    $item->fill([
                        'id_matkul' => $schedule->id_matkul,
                        'sks' => $schedule->sks,
                        'is_upload' => false,
                        'is_mbkm' => false,
                        'is_approve' => true,
                        'status' => 'approve',
                    ])->saveOrFail();
                    $result->push($item->refresh()->load(['matkul', 'jadwalKelasMatkul.jadwalKelasDosen.dosen']));
                }
            }

            return $result;
        });

        $this->audit?->log(
            action: 'akademik.krs.register_bulk.created',
            actorId: $actorId,
            entityType: 'krs_mahasiswa_matkul',
            entityId: 'bulk',
            after: ['id_mahasiswa' => $data->mahasiswaIds, 'id_jadwal_kelas_matkul' => $data->jadwalKelasMatkulIds, 'count' => $records->count()],
            summary: 'Registrasi mata kuliah mahasiswa disimpan secara bulk',
        );

        return $records;
    }
}
