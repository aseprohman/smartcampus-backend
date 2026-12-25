<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeProfilLulusanCplData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeProfilLulusanCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusanCpl;



final readonly class CreateObeProfilLulusanCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeProfilLulusanCplMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeProfilLulusanCplData $data, ?string $actorId = null, array $forcedAttributes = []): ObeProfilLulusanCpl
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeProfilLulusanCpl {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}