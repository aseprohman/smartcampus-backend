<?php

namespace App\Modules\Akademik\Application\Queries\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class GetMPerguruanTinggiDetailQuery
{
    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = MPerguruanTinggi::query()->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}