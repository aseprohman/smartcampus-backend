<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\StoreMKurikulumMatkulData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumMatkul;
use Illuminate\Database\Eloquent\Collection;

final readonly class CreateMKurikulumMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumMatkulMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(StoreMKurikulumMatkulData $data, ?string $actorId = null, array $forcedAttributes = []): Collection
    {
        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): Collection {
                $records = new Collection();
                $sharedAttributes = array_merge($data->sharedAttributes, $forcedAttributes);

                foreach ($data->idMatkul as $idMatkul) {
                    $model = MKurikulumMatkul::query()->firstOrNew([
                        'id_kurikulum' => $sharedAttributes['id_kurikulum'] ?? null,
                        'id_matkul' => $idMatkul,
                    ]);

                    $this->service->fill($model, array_merge($sharedAttributes, [
                        'id_matkul' => $idMatkul,
                    ]));

                    $model->saveOrFail();
                    $records->push($model->refresh());
                }

                return $records;
            });
        } catch (\Throwable $throwable) {
            throw $throwable;
        }
    }
}
