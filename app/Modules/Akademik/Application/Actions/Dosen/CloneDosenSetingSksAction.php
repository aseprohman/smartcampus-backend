<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\CloneDosenSetingSksData;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final readonly class CloneDosenSetingSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ?IamAuditLoggerService $audit = null,
    ) {}

    public function execute(CloneDosenSetingSksData $data, ?string $actorId = null): Collection
    {
        $sourceRecords = DosenSetingSks::query()
            ->where('id_tahun_akademik', $data->sourceTahunAkademikId)
            ->orderBy('id')
            ->get();

        if ($sourceRecords->isEmpty()) {
            throw ValidationException::withMessages([
                'source_tahun_akademik_id' => 'Tidak ada setting SKS pada tahun akademik sumber.',
            ]);
        }

        $records = $this->transactions->run(function () use ($data, $sourceRecords): Collection {
            $records = new Collection();

            foreach ($sourceRecords as $source) {
                $target = DosenSetingSks::withTrashed()
                    ->where('id_dosen', $source->id_dosen)
                    ->where('id_tahun_akademik', $data->targetTahunAkademikId)
                    ->first();

                if (! $target instanceof DosenSetingSks) {
                    $target = new DosenSetingSks([
                        'id_dosen' => $source->id_dosen,
                        'id_tahun_akademik' => $data->targetTahunAkademikId,
                    ]);
                } elseif ($target->trashed()) {
                    $target->restore();
                }

                $target->sks = $source->sks;
                $target->saveOrFail();
                $records->push($target->refresh()->load(['dosen', 'tahunAkademik']));
            }

            return $records;
        });

        $this->audit?->log(
            action: 'akademik.dosen.seting_sks.cloned',
            actorId: $actorId,
            entityType: 'dosen_seting_sks',
            entityId: (string) $data->targetTahunAkademikId,
            after: [
                'source_tahun_akademik_id' => $data->sourceTahunAkademikId,
                'target_tahun_akademik_id' => $data->targetTahunAkademikId,
                'cloned_count' => $records->count(),
            ],
            summary: 'Setting SKS dosen dikloning antar tahun akademik',
        );

        return $records;
    }
}
