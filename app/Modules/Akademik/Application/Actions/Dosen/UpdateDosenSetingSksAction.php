<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenSetingSkData;
use App\Modules\Akademik\Application\Services\Dosen\DosenSetingSksMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateDosenSetingSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenSetingSksMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateDosenSetingSkData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): DosenSetingSks
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): DosenSetingSks {
                $query = DosenSetingSks::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof DosenSetingSks) {
                    throw (new ModelNotFoundException())->setModel(DosenSetingSks::class, [$id]);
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