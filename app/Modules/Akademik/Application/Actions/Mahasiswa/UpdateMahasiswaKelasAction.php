<?php

namespace App\Modules\Akademik\Application\Actions\Mahasiswa;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Mahasiswa\UpdateMahasiswaKelaData;
use App\Modules\Akademik\Application\Services\Mahasiswa\MahasiswaKelasMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\MahasiswaKelas;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMahasiswaKelasAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKelasMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaKelaData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [],
    ): MahasiswaKelas
    {
        return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): MahasiswaKelas {
            $query = MahasiswaKelas::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaKelas) {
                throw (new ModelNotFoundException())->setModel(MahasiswaKelas::class, [$id]);
            }

            $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}