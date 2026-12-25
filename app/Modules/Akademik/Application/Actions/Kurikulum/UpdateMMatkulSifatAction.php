<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMMatkulSifatData;
use App\Modules\Akademik\Application\Services\Kurikulum\MMatkulSifatMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulSifat;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMMatkulSifatAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MMatkulSifatMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMMatkulSifatData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MMatkulSifat
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MMatkulSifat {
                $query = MMatkulSifat::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MMatkulSifat) {
                    throw (new ModelNotFoundException())->setModel(MMatkulSifat::class, [$id]);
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