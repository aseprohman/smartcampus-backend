<?php

namespace App\Modules\Akademik\Application\Actions\Perwalian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Perwalian\UpdateDosenPerwalianData;
use App\Modules\Akademik\Application\Services\Perwalian\DosenPerwalianMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateDosenPerwalianAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenPerwalianMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateDosenPerwalianData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): DosenPerwalian
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): DosenPerwalian {
                $query = DosenPerwalian::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof DosenPerwalian) {
                    throw (new ModelNotFoundException())->setModel(DosenPerwalian::class, [$id]);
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