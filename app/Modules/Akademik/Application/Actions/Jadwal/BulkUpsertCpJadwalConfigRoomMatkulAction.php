<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\BulkUpsertCpJadwalConfigRoomMatkulItemData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigRoomMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigRoomMatkul;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class BulkUpsertCpJadwalConfigRoomMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigRoomMatkulMutationService $service,

    ) {}

    /**
     * @param array<int, BulkUpsertCpJadwalConfigRoomMatkulItemData> $items
     * @param array<string, mixed> $sharedAttributes
     * @param array<string, mixed> $constraints
     */
    public function execute(
        array $items,
        ?string $actorId = null,
        array $sharedAttributes = [],
        array $constraints = [],
    ): Collection
    {
        return $this->transactions->run(function () use ($items, $actorId, $sharedAttributes, $constraints): Collection {
            $records = new Collection();

            foreach ($items as $item) {
                if ($item->id !== null && trim($item->id) !== '') {
                    $query = CpJadwalConfigRoomMatkul::query()->where('id', $item->id);

                    foreach ($constraints as $column => $value) {
                        if ($value === null || $value === '') {
                            continue;
                        }

                        $query->where((string) $column, $value);
                    }

                    $model = $query->first();

                    if (! $model instanceof CpJadwalConfigRoomMatkul) {
                        throw (new ModelNotFoundException())->setModel(CpJadwalConfigRoomMatkul::class, [$item->id]);
                    }

                    $this->service->fill($model, array_merge($item->attributes, $sharedAttributes));

                } else {
                    $model = $this->service->makeFilled(array_merge($item->attributes, $sharedAttributes));


                }
                $model->saveOrFail();
                $records->push($model->refresh());
            }

            return $records;
        });
    }
}