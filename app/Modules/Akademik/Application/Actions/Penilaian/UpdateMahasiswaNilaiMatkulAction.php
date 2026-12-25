<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\UpdateMahasiswaNilaiMatkulData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaNilaiMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMahasiswaNilaiMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaNilaiMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaNilaiMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaNilaiMatkul
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MahasiswaNilaiMatkul {
                $query = MahasiswaNilaiMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaNilaiMatkul) {
                    throw (new ModelNotFoundException())->setModel(MahasiswaNilaiMatkul::class, [$id]);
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