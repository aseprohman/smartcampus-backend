<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenMengajarData;
use App\Modules\Akademik\Application\Services\Dosen\DosenMengajarMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use Illuminate\Database\Eloquent\ModelNotFoundException;



final readonly class UpdateDosenMengajarAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenMengajarMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateDosenMengajarData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): DosenMengajar
    {

        try {
            return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): DosenMengajar {
                $query = DosenMengajar::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof DosenMengajar) {
                    throw (new ModelNotFoundException())->setModel(DosenMengajar::class, [$id]);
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