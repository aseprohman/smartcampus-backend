<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\UpdateProgramKuliahData;
use App\Modules\Akademik\Application\Services\Master\ProgramKuliahMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateProgramKuliahAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ProgramKuliahMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateProgramKuliahData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ProgramKuliah
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ProgramKuliah {
                $query = ProgramKuliah::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ProgramKuliah) {
                    throw (new ModelNotFoundException())->setModel(ProgramKuliah::class, [$id]);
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