<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMahasiswaAktivitasLogbookDokumentasiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaAktivitasLogbookDokumentasi
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MahasiswaAktivitasLogbookDokumentasi {
            $query = MahasiswaAktivitasLogbookDokumentasi::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaAktivitasLogbookDokumentasi) {
                throw (new ModelNotFoundException())->setModel(MahasiswaAktivitasLogbookDokumentasi::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}