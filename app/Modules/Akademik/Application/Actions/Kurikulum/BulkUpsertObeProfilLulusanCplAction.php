<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\BulkUpsertObeProfilLulusanCplData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeProfilLulusanCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusanCpl;
use Illuminate\Database\Eloquent\Collection;

final readonly class BulkUpsertObeProfilLulusanCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeProfilLulusanCplMutationService $service,
    ) {}

    public function execute(
        BulkUpsertObeProfilLulusanCplData $data,
        ?string $actorId = null,
    ): Collection
    {
        return $this->transactions->run(function () use ($data): Collection {
            $existingRecords = ObeProfilLulusanCpl::query()
                ->where('id_obe_profil_lulusan', $data->idObeProfilLulusan)
                ->get()
                ->groupBy('id_obe_cpl');

            $requestedCplIds = collect($data->idObeCpl)
                ->map(static fn (int $id): int => $id)
                ->values();

            foreach ($requestedCplIds as $idObeCpl) {
                /** @var \Illuminate\Database\Eloquent\Collection<int, ObeProfilLulusanCpl> $matches */
                $matches = $existingRecords->get($idObeCpl, new Collection());
                $model = $matches->sortBy('id')->first();

                if ($matches->count() > 1) {
                    ObeProfilLulusanCpl::query()
                        ->where('id_obe_profil_lulusan', $data->idObeProfilLulusan)
                        ->where('id_obe_cpl', $idObeCpl)
                        ->where('id', '!=', $model->id)
                        ->delete();
                }

                if (! $model instanceof ObeProfilLulusanCpl) {
                    $model = $this->service->makeFilled([
                        'id_obe_profil_lulusan' => $data->idObeProfilLulusan,
                        'id_obe_cpl' => $idObeCpl,
                    ]);

                    $model->saveOrFail();
                }
            }

            return ObeProfilLulusanCpl::query()
                ->with(['obeCpl', 'obeProfilLulusan'])
                ->where('id_obe_profil_lulusan', $data->idObeProfilLulusan)
                ->whereIn('id_obe_cpl', $requestedCplIds->all())
                ->orderBy('id')
                ->get();
        });
    }
}
