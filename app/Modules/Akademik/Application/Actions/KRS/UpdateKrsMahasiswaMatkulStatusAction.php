<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

final readonly class UpdateKrsMahasiswaMatkulStatusAction
{
    private const ALLOWED_STATUSES = [
        'approve',
        'reject',
    ];

    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(
        string $id,
        string $status,
        ?string $actorId = null,
        array $constraints = [],
    ): KrsMahasiswaMatkul
    {
        $status = trim(strtolower($status));

        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException(sprintf('Status [%s] tidak didukung untuk KrsMahasiswaMatkul.', $status));
        }

        return $this->transactions->run(function () use ($id, $status, $actorId, $constraints): KrsMahasiswaMatkul {
            $query = KrsMahasiswaMatkul::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof KrsMahasiswaMatkul) {
                throw (new ModelNotFoundException())->setModel(KrsMahasiswaMatkul::class, [$id]);
            }

            $model->status = $status;

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}