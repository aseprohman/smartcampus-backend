<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigAvailabilityData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigAvailabilityMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigAvailability;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateCpJadwalConfigAvailabilityAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigAvailabilityMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateCpJadwalConfigAvailabilityData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): CpJadwalConfigAvailability
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): CpJadwalConfigAvailability {
                $query = CpJadwalConfigAvailability::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof CpJadwalConfigAvailability) {
                    throw (new ModelNotFoundException())->setModel(CpJadwalConfigAvailability::class, [$id]);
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