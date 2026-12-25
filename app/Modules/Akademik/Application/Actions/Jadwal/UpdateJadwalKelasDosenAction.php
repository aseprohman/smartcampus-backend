<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateJadwalKelasDosenData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasDosenMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateJadwalKelasDosenAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private JadwalKelasDosenMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateJadwalKelasDosenData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): JadwalKelasDosen
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): JadwalKelasDosen {
                $query = JadwalKelasDosen::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof JadwalKelasDosen) {
                    throw (new ModelNotFoundException())->setModel(JadwalKelasDosen::class, [$id]);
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