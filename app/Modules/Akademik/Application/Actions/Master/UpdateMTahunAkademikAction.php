<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\UpdateMTahunAkademikData;
use App\Modules\Akademik\Application\Services\Master\MTahunAkademikMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMTahunAkademikAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MTahunAkademikMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMTahunAkademikData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MTahunAkademik {
        return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): MTahunAkademik {
            $query = MTahunAkademik::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->lockForUpdate()->first();

            if (! $model instanceof MTahunAkademik) {
                throw (new ModelNotFoundException())->setModel(MTahunAkademik::class, [$id]);
            }

            $attributes = array_merge($data->attributes, $forcedAttributes);

            if (($attributes['is_active'] ?? null) === true) {
                MTahunAkademik::query()
                    ->whereKeyNot($model->getKey())
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'updated_at' => now(),
                    ]);
            }

            $this->service->fill($model, $attributes);

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}
