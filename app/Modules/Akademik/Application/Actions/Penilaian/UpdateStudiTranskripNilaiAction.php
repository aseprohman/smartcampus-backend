<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\UpdateStudiTranskripNilaiData;
use App\Modules\Akademik\Application\Services\Penilaian\StudiTranskripNilaiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskripNilai;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateStudiTranskripNilaiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private StudiTranskripNilaiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateStudiTranskripNilaiData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): StudiTranskripNilai
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): StudiTranskripNilai {
                $query = StudiTranskripNilai::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof StudiTranskripNilai) {
                    throw (new ModelNotFoundException())->setModel(StudiTranskripNilai::class, [$id]);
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