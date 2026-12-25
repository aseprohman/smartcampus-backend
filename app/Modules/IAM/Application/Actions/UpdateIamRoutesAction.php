<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\UpdateIamRouteData;
use App\Modules\IAM\Application\Services\IamRoutesMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutes;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateIamRoutesAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRoutesMutationService $service,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateIamRouteData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = [],
    ): IamRoutes
    {
        return $this->transactions->run(function () use ($id, $data, $actorId, $constraints, $forcedAttributes): IamRoutes {
            $query = IamRoutes::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof IamRoutes) {
                throw (new ModelNotFoundException())->setModel(IamRoutes::class, [$id]);
            }

            $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

            $model->saveOrFail();

            return $model->refresh();
        });
    }
}