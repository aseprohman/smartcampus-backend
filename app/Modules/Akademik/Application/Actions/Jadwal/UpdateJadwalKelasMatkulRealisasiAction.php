<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateJadwalKelasMatkulRealisasiData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasMatkulRealisasiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateJadwalKelasMatkulRealisasiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private JadwalKelasMatkulRealisasiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateJadwalKelasMatkulRealisasiData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): JadwalKelasMatkulRealisasi
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): JadwalKelasMatkulRealisasi {
                $query = JadwalKelasMatkulRealisasi::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof JadwalKelasMatkulRealisasi) {
                    throw (new ModelNotFoundException())->setModel(JadwalKelasMatkulRealisasi::class, [$id]);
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