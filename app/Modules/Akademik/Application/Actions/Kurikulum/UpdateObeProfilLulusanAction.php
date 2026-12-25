<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeProfilLulusanData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeProfilLulusanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusan;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateObeProfilLulusanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeProfilLulusanMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateObeProfilLulusanData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): ObeProfilLulusan
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): ObeProfilLulusan {
                $query = ObeProfilLulusan::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof ObeProfilLulusan) {
                    throw (new ModelNotFoundException())->setModel(ObeProfilLulusan::class, [$id]);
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