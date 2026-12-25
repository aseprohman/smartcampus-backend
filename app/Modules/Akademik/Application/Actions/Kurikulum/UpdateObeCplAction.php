<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeCplData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpl;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeCplMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeCplData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeCpl
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeCpl {
                $query = ObeCpl::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeCpl) {
                    throw (new ModelNotFoundException())->setModel(ObeCpl::class, [$id]);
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