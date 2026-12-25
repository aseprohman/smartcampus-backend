<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMMatkulData;
use App\Modules\Akademik\Application\Services\Kurikulum\MMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MMatkul
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MMatkul {
                $query = MMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MMatkul) {
                    throw (new ModelNotFoundException())->setModel(MMatkul::class, [$id]);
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