<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeProfilLulusanData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeProfilLulusanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusan;



final readonly class CreateObeProfilLulusanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeProfilLulusanMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeProfilLulusanData $data, ?string $actorId = null, array $forcedAttributes = []): ObeProfilLulusan
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeProfilLulusan {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}