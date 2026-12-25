<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateMProdiAllData;
use App\Modules\Akademik\Application\Services\Master\MProdiAllMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;



final readonly class CreateMProdiAllAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MProdiAllMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMProdiAllData $data, ?string $actorId = null, array $forcedAttributes = []): MProdiAll
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MProdiAll {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}