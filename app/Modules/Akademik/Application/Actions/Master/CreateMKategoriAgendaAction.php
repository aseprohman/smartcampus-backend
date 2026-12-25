<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateMKategoriAgendaData;
use App\Modules\Akademik\Application\Services\Master\MKategoriAgendaMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MKategoriAgenda;

final readonly class CreateMKategoriAgendaAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKategoriAgendaMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMKategoriAgendaData $data, ?string $actorId = null, array $forcedAttributes = []): MKategoriAgenda
    {
        return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MKategoriAgenda {
            $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}