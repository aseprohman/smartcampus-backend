<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigMainData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigMainMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateCpJadwalConfigMainAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigMainMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateCpJadwalConfigMainData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): CpJadwalConfigMain
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): CpJadwalConfigMain {
                $query = CpJadwalConfigMain::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof CpJadwalConfigMain) {
                    throw (new ModelNotFoundException())->setModel(CpJadwalConfigMain::class, [$id]);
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