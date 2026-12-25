<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\GenerateTanggalPerkuliahanData;
use App\Modules\Akademik\Application\Services\Jadwal\TanggalPerkuliahanGenerator;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;

final readonly class GenerateTanggalPerkuliahanAction
{
    public function __construct(
        private TanggalPerkuliahanGenerator $generator,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    public function execute(GenerateTanggalPerkuliahanData $data, ?string $actorId = null): array
    {
        $result = $this->generator->generate($data);

        $this->audit?->log(
            action: 'akademik.jadwal.tanggal_perkuliahan.generated',
            actorId: $actorId,
            entityType: 'jadwal_kelas_matkul',
            entityId: $data->jadwalId === null ? null : (string) $data->jadwalId,
            after: [
                'filter' => [
                    'id_jadwal' => $data->jadwalId,
                    'id_prodi' => $data->prodiId,
                    'id_tahun_akademik' => $data->tahunAkademikId,
                    'id_prodi_kelas' => $data->prodiKelasId,
                ],
                'result' => $result,
            ],
            summary: 'Tanggal perkuliahan dibuat',
        );

        return $result;
    }
}
