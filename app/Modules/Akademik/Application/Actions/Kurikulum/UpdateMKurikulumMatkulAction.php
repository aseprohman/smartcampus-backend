<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumMatkulData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMKurikulumMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMKurikulumMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MKurikulumMatkul
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MKurikulumMatkul {
                $query = MKurikulumMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MKurikulumMatkul) {
                    throw (new ModelNotFoundException())->setModel(MKurikulumMatkul::class, [$id]);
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