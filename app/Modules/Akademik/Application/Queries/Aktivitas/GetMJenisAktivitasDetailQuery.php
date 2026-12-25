<?php

namespace App\Modules\Akademik\Application\Queries\Aktivitas;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MJenisAktivitas;
use Illuminate\Database\Eloquent\Model;

final readonly class GetMJenisAktivitasDetailQuery
{
    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = MJenisAktivitas::query()->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}
