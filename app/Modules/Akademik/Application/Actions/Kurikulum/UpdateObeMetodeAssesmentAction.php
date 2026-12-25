<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeMetodeAssesmentData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeMetodeAssesmentMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodeAssesment;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeMetodeAssesmentAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeMetodeAssesmentMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeMetodeAssesmentData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeMetodeAssesment
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeMetodeAssesment {
                $query = ObeMetodeAssesment::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeMetodeAssesment) {
                    throw (new ModelNotFoundException())->setModel(ObeMetodeAssesment::class, [$id]);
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