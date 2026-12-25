<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\UpdateMahasiswaKonversiNilaiData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaKonversiNilaiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMahasiswaKonversiNilaiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKonversiNilaiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaKonversiNilaiData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaKonversiNilai
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MahasiswaKonversiNilai {
                $query = MahasiswaKonversiNilai::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaKonversiNilai) {
                    throw (new ModelNotFoundException())->setModel(MahasiswaKonversiNilai::class, [$id]);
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