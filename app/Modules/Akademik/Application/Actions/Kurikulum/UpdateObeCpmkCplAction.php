<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeCpmkCplData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeCpmkCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeCpmkCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeCpmkCplMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeCpmkCplData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeCpmkCpl
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeCpmkCpl {
                $query = ObeCpmkCpl::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeCpmkCpl) {
                    throw (new ModelNotFoundException())->setModel(ObeCpmkCpl::class, [$id]);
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