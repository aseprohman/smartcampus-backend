<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\KRS\UpdateKrsMahasiswaMatkulData;
use App\Modules\Akademik\Application\Services\KRS\KrsMahasiswaMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateKrsMahasiswaMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private KrsMahasiswaMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateKrsMahasiswaMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): KrsMahasiswaMatkul
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): KrsMahasiswaMatkul {
                $query = KrsMahasiswaMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof KrsMahasiswaMatkul) {
                    throw (new ModelNotFoundException())->setModel(KrsMahasiswaMatkul::class, [$id]);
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