<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMKurikulumData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateMKurikulumAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMKurikulumData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MKurikulum
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MKurikulum {
                $query = MKurikulum::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MKurikulum) {
                    throw (new ModelNotFoundException())->setModel(MKurikulum::class, [$id]);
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