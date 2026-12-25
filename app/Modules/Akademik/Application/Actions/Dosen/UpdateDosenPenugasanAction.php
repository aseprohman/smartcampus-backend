<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenPenugasanData;
use App\Modules\Akademik\Application\Services\Dosen\DosenPenugasanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateDosenPenugasanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenPenugasanMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateDosenPenugasanData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): DosenPenugasan
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): DosenPenugasan {
                $query = DosenPenugasan::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof DosenPenugasan) {
                    throw (new ModelNotFoundException())->setModel(DosenPenugasan::class, [$id]);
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