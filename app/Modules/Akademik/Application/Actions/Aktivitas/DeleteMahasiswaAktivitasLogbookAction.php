<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteMahasiswaAktivitasLogbookAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaAktivitasLogbook
    {
        return $this->transactions->run(function () use ($id, $constraints): MahasiswaAktivitasLogbook {
            $query = MahasiswaAktivitasLogbook::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaAktivitasLogbook) {
                throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasLogbook::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}
