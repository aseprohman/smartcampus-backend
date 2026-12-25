<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateMNilaiBobotData;
use App\Modules\Akademik\Application\Services\Master\MNilaiBobotMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;

final readonly class CreateMNilaiBobotAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MNilaiBobotMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMNilaiBobotData $data, ?string $actorId = null, array $forcedAttributes = []): MNilaiBobot
    {

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): MNilaiBobot {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
