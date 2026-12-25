<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateMAgendaAkademikData;
use App\Modules\Akademik\Application\Services\Master\MAgendaAkademikMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;

final readonly class CreateMAgendaAkademikAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MAgendaAkademikMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMAgendaAkademikData $data, ?string $actorId = null, array $forcedAttributes = []): MAgendaAkademik
    {
        return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MAgendaAkademik {
            $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}