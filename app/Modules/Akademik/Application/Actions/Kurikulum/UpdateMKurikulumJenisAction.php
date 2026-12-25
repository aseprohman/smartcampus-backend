<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumJeniData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumJenisMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumJenis;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMKurikulumJenisAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumJenisMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMKurikulumJeniData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MKurikulumJenis
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MKurikulumJenis {
                $query = MKurikulumJenis::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MKurikulumJenis) {
                    throw (new ModelNotFoundException())->setModel(MKurikulumJenis::class, [$id]);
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