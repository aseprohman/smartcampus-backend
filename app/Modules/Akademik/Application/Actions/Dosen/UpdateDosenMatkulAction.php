<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenMatkulData;
use App\Modules\Akademik\Application\Services\Dosen\DosenMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateDosenMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateDosenMatkulData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): DosenMatkul
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): DosenMatkul {
                $query = DosenMatkul::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof DosenMatkul) {
                    throw (new ModelNotFoundException())->setModel(DosenMatkul::class, [$id]);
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