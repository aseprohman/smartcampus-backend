<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class GetObeCpmkCplDetailQuery
{
    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = ObeCpmkCpl::query()->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}