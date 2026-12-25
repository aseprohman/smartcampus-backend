<?php

namespace App\Modules\Akademik\Domain\Contracts\Kalender;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface KalenderAkademikRepositoryInterface
{
    public function paginate(array $criteria = [], int $perPage = 15, ?int $page = null): LengthAwarePaginator;
}
