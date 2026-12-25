<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateJadwalKelasMatkulData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateJadwalKelasMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private JadwalKelasMatkulMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateJadwalKelasMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): JadwalKelasMatkul {

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): JadwalKelasMatkul {
                $query = JadwalKelasMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof JadwalKelasMatkul) {
                    throw (new ModelNotFoundException)->setModel(JadwalKelasMatkul::class, [$id]);
                }

                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                if ($data->dosenIds !== null) {
                    $this->service->syncDosen($model, $data->dosenIds);
                }

                return $model->refresh()->load('jadwalKelasDosen');
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
