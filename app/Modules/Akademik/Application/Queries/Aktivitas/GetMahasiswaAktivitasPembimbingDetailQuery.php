<?php

namespace App\Modules\Akademik\Application\Queries\Aktivitas;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;
use Illuminate\Database\Eloquent\Model;

final readonly class GetMahasiswaAktivitasPembimbingDetailQuery
{
    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = MahasiswaAktivitasPembimbing::query()
            ->with(['pembimbing.hrBiodata', 'kategoriKegiatan'])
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
