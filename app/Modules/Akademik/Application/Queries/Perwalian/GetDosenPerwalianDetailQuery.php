<?php

namespace App\Modules\Akademik\Application\Queries\Perwalian;

use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class GetDosenPerwalianDetailQuery
{
    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = DosenPerwalian::query()->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}