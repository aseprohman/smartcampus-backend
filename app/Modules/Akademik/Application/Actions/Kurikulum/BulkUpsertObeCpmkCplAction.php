<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeCpmkCplItemData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeCpmkCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class BulkUpsertObeCpmkCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeCpmkCplMutationService $service,

    ) {}

    /**
     * @param array<int, BulkUpsertObeCpmkCplItemData> $items
     * @param array<string, mixed> $sharedAttributes
     * @param array<string, mixed> $constraints
     */
    public function execute(
        array $items,
        ?string $actorId = null,
        array $sharedAttributes = [],
        array $constraints = [],
    ): Collection
    {
        return $this->transactions->run(function () use ($items, $actorId, $sharedAttributes, $constraints): Collection {
            $records = new Collection();

            foreach ($items as $item) {
                if ($item->id !== null && trim($item->id) !== '') {
                    $query = ObeCpmkCpl::query()->where('id', $item->id);

                    foreach ($constraints as $column => $value) {
                        if ($value === null || $value === '') {
                            continue;
                        }

                        $query->where((string) $column, $value);
                    }

                    $model = $query->first();

                    if (! $model instanceof ObeCpmkCpl) {
                        throw (new ModelNotFoundException())->setModel(ObeCpmkCpl::class, [$item->id]);
                    }

                    $this->service->fill($model, array_merge($item->attributes, $sharedAttributes));

                } else {
                    $model = $this->service->makeFilled(array_merge($item->attributes, $sharedAttributes));


                }
                $model->saveOrFail();
                $records->push($model->refresh());
            }

            return $records;
        });
    }

    /**
     * @param array<int, BulkUpsertObeCpmkCplItemData> $items
     */
    public function upsertForCpl(
        int $kurikulumId,
        int $cplId,
        array $items,
        ?string $actorId = null,
    ): Collection {
        return $this->transactions->run(function () use ($kurikulumId, $cplId, $items): Collection {
            $records = new Collection();

            foreach ($items as $item) {
                $cpmkId = $item->attributes['id_obe_cpmk'] ?? null;

                $model = ObeCpmkCpl::query()
                    ->where('id_obe_cpl', $cplId)
                    ->where('id_obe_cpmk', $cpmkId)
                    ->whereHas('obeCpmk.kurikulumMatkul', static function ($query) use ($kurikulumId): void {
                        $query->where('id_kurikulum', $kurikulumId);
                    })
                    ->first();

                if (! $model instanceof ObeCpmkCpl) {
                    $model = $this->service->makeFilled($item->attributes);
                } else {
                    $this->service->fill($model, $item->attributes);
                }

                $model->saveOrFail();
                $records->push($model->refresh());
            }

            return $records;
        });
    }
}
