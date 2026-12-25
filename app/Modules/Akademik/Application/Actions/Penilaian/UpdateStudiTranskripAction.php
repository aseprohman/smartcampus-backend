<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\UpdateStudiTranskripData;
use App\Modules\Akademik\Application\Services\Penilaian\StudiTranskripMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskrip;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateStudiTranskripAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private StudiTranskripMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateStudiTranskripData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): StudiTranskrip
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): StudiTranskrip {
                $query = StudiTranskrip::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof StudiTranskrip) {
                    throw (new ModelNotFoundException())->setModel(StudiTranskrip::class, [$id]);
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