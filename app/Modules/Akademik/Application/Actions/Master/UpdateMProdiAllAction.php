<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\UpdateMProdiAllData;
use App\Modules\Akademik\Application\Services\Master\MProdiAllMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMProdiAllAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MProdiAllMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMProdiAllData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MProdiAll
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MProdiAll {
                $query = MProdiAll::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MProdiAll) {
                    throw (new ModelNotFoundException())->setModel(MProdiAll::class, [$id]);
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