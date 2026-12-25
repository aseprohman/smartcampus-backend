<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\KRS\UpdateKrsMahasiswaData;
use App\Modules\Akademik\Application\Services\KRS\KrsMahasiswaMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateKrsMahasiswaAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private KrsMahasiswaMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateKrsMahasiswaData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): KrsMahasiswa
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): KrsMahasiswa {
                $query = KrsMahasiswa::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof KrsMahasiswa) {
                    throw (new ModelNotFoundException())->setModel(KrsMahasiswa::class, [$id]);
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