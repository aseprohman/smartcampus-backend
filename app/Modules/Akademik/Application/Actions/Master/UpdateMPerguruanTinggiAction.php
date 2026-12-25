<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\UpdateMPerguruanTinggiData;
use App\Modules\Akademik\Application\Services\Master\MPerguruanTinggiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMPerguruanTinggiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MPerguruanTinggiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMPerguruanTinggiData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MPerguruanTinggi
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MPerguruanTinggi {
                $query = MPerguruanTinggi::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MPerguruanTinggi) {
                    throw (new ModelNotFoundException())->setModel(MPerguruanTinggi::class, [$id]);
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