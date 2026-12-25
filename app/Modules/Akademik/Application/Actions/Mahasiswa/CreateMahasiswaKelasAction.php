<?php

namespace App\Modules\Akademik\Application\Actions\Mahasiswa;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Mahasiswa\CreateMahasiswaKelaData;
use App\Modules\Akademik\Application\Services\Mahasiswa\MahasiswaKelasMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\MahasiswaKelas;

final readonly class CreateMahasiswaKelasAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKelasMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMahasiswaKelaData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaKelas
    {
        return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MahasiswaKelas {
            $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}