<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MKategoriAgenda;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteMKategoriAgendaAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MKategoriAgenda
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MKategoriAgenda {
            $query = MKategoriAgenda::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MKategoriAgenda) {
                throw (new ModelNotFoundException())->setModel(MKategoriAgenda::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}