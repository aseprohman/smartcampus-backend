<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeKategoriData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeKategoriMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeKategori;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeKategoriAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeKategoriMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeKategoriData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeKategori
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeKategori {
                $query = ObeKategori::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeKategori) {
                    throw (new ModelNotFoundException())->setModel(ObeKategori::class, [$id]);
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