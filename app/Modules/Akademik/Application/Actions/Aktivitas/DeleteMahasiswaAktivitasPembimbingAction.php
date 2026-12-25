<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

final readonly class DeleteMahasiswaAktivitasPembimbingAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaAktivitasPembimbing
    {
        return $this->transactions->run(function () use ($id, $constraints): MahasiswaAktivitasPembimbing {
            $query = MahasiswaAktivitasPembimbing::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaAktivitasPembimbing) {
                throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasPembimbing::class, [$id]);
            }

            if (filled($model->id_feeder)) {
                throw ValidationException::withMessages([
                    'id_feeder' => ['Pembimbing yang sudah tersinkron ke Feeder tidak boleh dihapus.'],
                ]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}
