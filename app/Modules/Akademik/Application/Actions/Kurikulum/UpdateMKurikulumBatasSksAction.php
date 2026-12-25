<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumBatasSkData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumBatasSksMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumBatasSks;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMKurikulumBatasSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumBatasSksMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMKurikulumBatasSkData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MKurikulumBatasSks
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MKurikulumBatasSks {
                $query = MKurikulumBatasSks::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MKurikulumBatasSks) {
                    throw (new ModelNotFoundException())->setModel(MKurikulumBatasSks::class, [$id]);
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