<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeRpsPertemuanData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeRpsPertemuanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeRpsPertemuanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeRpsPertemuanMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeRpsPertemuanData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeRpsPertemuan
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeRpsPertemuan {
                $query = ObeRpsPertemuan::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeRpsPertemuan) {
                    throw (new ModelNotFoundException())->setModel(ObeRpsPertemuan::class, [$id]);
                }


                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                if ($data->cpmkSubcpmkMode !== null && $data->cpmkSubcpmkIds !== null) {
                    $this->service->syncCpmkSubcpmk(
                        $model,
                        $data->cpmkSubcpmkMode,
                        $data->cpmkSubcpmkIds,
                    );
                }

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}
