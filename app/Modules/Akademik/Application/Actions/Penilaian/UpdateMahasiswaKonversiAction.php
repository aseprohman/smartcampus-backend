<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\UpdateMahasiswaKonversiData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaKonversiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMahasiswaKonversiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKonversiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaKonversiData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaKonversi
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MahasiswaKonversi {
                $query = MahasiswaKonversi::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaKonversi) {
                    throw (new ModelNotFoundException())->setModel(MahasiswaKonversi::class, [$id]);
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