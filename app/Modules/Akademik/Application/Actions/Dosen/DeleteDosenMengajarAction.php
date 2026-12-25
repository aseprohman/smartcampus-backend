<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteDosenMengajarAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): DosenMengajar
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): DosenMengajar {
            $query = DosenMengajar::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof DosenMengajar) {
                throw (new ModelNotFoundException())->setModel(DosenMengajar::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}