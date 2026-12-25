<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\UpdateMNilaiBobotData;
use App\Modules\Akademik\Application\Services\Master\MNilaiBobotMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMNilaiBobotAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MNilaiBobotMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMNilaiBobotData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MNilaiBobot {

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): MNilaiBobot {
                $query = MNilaiBobot::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MNilaiBobot) {
                    throw (new ModelNotFoundException)->setModel(MNilaiBobot::class, [$id]);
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
