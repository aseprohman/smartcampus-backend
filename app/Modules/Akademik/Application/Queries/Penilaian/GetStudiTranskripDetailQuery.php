<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskrip;
use Illuminate\Database\Eloquent\Model;

final readonly class GetStudiTranskripDetailQuery
{
    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = StudiTranskrip::query()
            ->with([
                'mahasiswa.hrBiodata',
                'mahasiswa.periodeMasuk',
                'mahasiswa.prodi.fakultasJurusan',
                'mahasiswa.prodiKelas',
                'mahasiswa.statusMahasiswa',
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
