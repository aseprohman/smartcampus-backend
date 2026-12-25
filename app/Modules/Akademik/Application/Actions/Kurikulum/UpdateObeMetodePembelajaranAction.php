<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeMetodePembelajaranData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeMetodePembelajaranMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodePembelajaran;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeMetodePembelajaranAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeMetodePembelajaranMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeMetodePembelajaranData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeMetodePembelajaran
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeMetodePembelajaran {
                $query = ObeMetodePembelajaran::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeMetodePembelajaran) {
                    throw (new ModelNotFoundException())->setModel(ObeMetodePembelajaran::class, [$id]);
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