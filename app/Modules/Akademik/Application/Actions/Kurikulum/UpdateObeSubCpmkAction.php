<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeSubCpmkData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeSubCpmkMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeSubCpmkAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeSubCpmkMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeSubCpmkData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeSubCpmk
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeSubCpmk {
                $query = ObeSubCpmk::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeSubCpmk) {
                    throw (new ModelNotFoundException())->setModel(ObeSubCpmk::class, [$id]);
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