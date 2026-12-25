<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigRoomMatkulData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigRoomMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigRoomMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateCpJadwalConfigRoomMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigRoomMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateCpJadwalConfigRoomMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): CpJadwalConfigRoomMatkul
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): CpJadwalConfigRoomMatkul {
                $query = CpJadwalConfigRoomMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof CpJadwalConfigRoomMatkul) {
                    throw (new ModelNotFoundException())->setModel(CpJadwalConfigRoomMatkul::class, [$id]);
                }


                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}