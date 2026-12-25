<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\CreateDosenMatkulData;
use App\Modules\Akademik\Application\Services\Dosen\DosenMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use Illuminate\Database\Eloquent\Collection;

final readonly class CreateDosenMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenMatkulMutationService $service,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    public function execute(CreateDosenMatkulData $data, ?string $actorId = null): Collection
    {
        $records = $this->transactions->run(function () use ($data): Collection {
            $records = new Collection();

            foreach ($data->matkulIds as $matkulId) {
                $model = DosenMatkul::query()->firstOrNew([
                    'id_dosen' => $data->dosenId,
                    'id_matkul' => $matkulId,
                ]);

                $this->service->fill($model, [
                    'id_dosen' => $data->dosenId,
                    'id_matkul' => $matkulId,
                ]);

                $model->saveOrFail();
                $records->push($model->refresh()->load(['dosen', 'matkul']));
            }

            return $records;
        });

        $this->audit?->log(
            action: 'akademik.dosen.pengampu.bulk_upserted',
            actorId: $actorId,
            entityType: 'dosen_matkul',
            entityId: (string) $data->dosenId,
            after: [
                'id_dosen' => $data->dosenId,
                'id_matkul' => $data->matkulIds,
                'upserted_count' => $records->count(),
            ],
            summary: 'Mata kuliah pengampu disimpan secara bulk',
        );

        return $records;
    }
}
