<?php

namespace App\Modules\Akademik\Application\Queries\Kurikulum;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use Illuminate\Database\Eloquent\Model;

final readonly class GetObeSubCpmkDetailQuery
{
    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = ObeSubCpmk::query()
            ->with([
                'obeCpmkCpl.obeCpmk',
                'obeCpmkCpl.obeCpl',
            ])
            ->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}
