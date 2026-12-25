<?php

namespace App\Modules\Akademik\Application\Queries\Master;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use Illuminate\Database\Eloquent\Model;

final readonly class GetMNilaiBobotDetailQuery
{
    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = MNilaiBobot::query()->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}
