<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class GetObeRpsPertemuanDetailQuery
{
    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = ObeRpsPertemuan::query()->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}