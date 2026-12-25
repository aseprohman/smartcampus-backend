<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\UpdateMAgendaAkademikData;
use App\Modules\Akademik\Application\Services\Master\MAgendaAkademikMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMAgendaAkademikAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MAgendaAkademikMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMAgendaAkademikData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [],
    ): MAgendaAkademik
    {
        return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MAgendaAkademik {
            $query = MAgendaAkademik::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MAgendaAkademik) {
                throw (new ModelNotFoundException())->setModel(MAgendaAkademik::class, [$id]);
            }

            $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}