<?php

namespace App\Modules\Akademik\Application\Actions\Perwalian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Perwalian\BulkUpsertDosenPerwalianItemData;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use Illuminate\Database\Eloquent\Collection;

final readonly class BulkUpsertDosenPerwalianAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    public function execute(
        BulkUpsertDosenPerwalianItemData $data,
        ?string $actorId = null,
    ): Collection
    {
        $records = $this->transactions->run(function () use ($data): Collection {
            $records = new Collection();

            foreach ($data->mahasiswaIds as $mahasiswaId) {
                $model = DosenPerwalian::withTrashed()
                    ->where('id_mahasiswa', $mahasiswaId)
                    ->where('id_tahun_akademik', $data->tahunAkademikId)
                    ->orderByDesc('id')
                    ->first();

                if (! $model instanceof DosenPerwalian) {
                    $model = new DosenPerwalian([
                        'id_mahasiswa' => $mahasiswaId,
                        'id_tahun_akademik' => $data->tahunAkademikId,
                    ]);
                } elseif ($model->trashed()) {
                    $model->restore();
                }

                $model->id_dosen = $data->dosenId;
                $model->saveOrFail();

                Mahasiswa::query()
                    ->whereKey($mahasiswaId)
                    ->update(['id_dosen_wali' => $data->dosenId]);

                $records->push($model->refresh());
            }

            return $records;
        });

        $this->audit?->log(
            action: 'akademik.perwalian.assignment.bulk_assigned',
            actorId: $actorId,
            entityType: 'dosen_perwalian',
            entityId: (string) $data->dosenId,
            after: [
                'id_dosen' => $data->dosenId,
                'id_tahun_akademik' => $data->tahunAkademikId,
                'mahasiswa_ids' => $data->mahasiswaIds,
                'assigned_count' => $records->count(),
            ],
            summary: 'Dosen wali ditetapkan untuk mahasiswa terpilih',
        );

        return $records;
    }
}
