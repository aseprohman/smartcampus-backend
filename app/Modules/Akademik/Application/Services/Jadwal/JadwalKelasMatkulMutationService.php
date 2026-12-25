<?php

namespace App\Modules\Akademik\Application\Services\Jadwal;

use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class JadwalKelasMatkulMutationService
{
    private const MODEL_CLASS = JadwalKelasMatkul::class;

    private const FILLABLE_FIELDS = ['id_program_kuliah', 'id_prodi', 'id_prodi_kelas', 'id_tahun_akademik', 'id_matkul', 'kelas', 'id_hari', 'id_ruangan', 'sks', 'jam_start', 'jam_end', 'tgl_mulai', 'jml_pertemuan', 'jml_pengajar', 'codegen', 'is_final', 'is_dateplan', 'css_class', 'id_feeder', 'is_validasi', 'is_online', 'tgl_akhir', 'tgl_tutup', 'kapasitas'];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function makeFilled(array $attributes): JadwalKelasMatkul
    {
        $model = $this->makeModel();

        $this->fill($model, $attributes);

        return $model;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function fill(Model $model, array $attributes): Model
    {
        foreach (self::FILLABLE_FIELDS as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }

            $model->{$field} = $this->normalizeAttribute($field, $attributes[$field]);
        }

        return $model;
    }

    /**
     * Replace the active lecturer assignments for one class schedule.
     *
     * @param  list<int>  $dosenIds
     */
    public function syncDosen(JadwalKelasMatkul $model, array $dosenIds): void
    {
        $dosenIds = array_values(array_unique(array_map(
            static fn (int|string $id): int => (int) $id,
            $dosenIds,
        )));

        $model->jadwalKelasDosen()
            ->when(
                $dosenIds !== [],
                static fn ($query) => $query->whereNotIn('id_dosen', $dosenIds),
            )
            ->delete();

        foreach ($dosenIds as $dosenId) {
            $assignment = JadwalKelasDosen::withTrashed()->firstOrNew([
                'id_jadwal_kelas_matkul' => $model->getKey(),
                'id_dosen' => $dosenId,
            ]);

            $assignment->deleted_at = null;
            $assignment->saveOrFail();
        }

        $model->unsetRelation('jadwalKelasDosen');
    }

    private function normalizeAttribute(string $column, mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if (in_array($column, ['email', 'username', 'code', 'slug'], true)) {
            return Str::lower($value);
        }

        return $value;
    }

    private function makeModel(): JadwalKelasMatkul
    {
        $modelClass = self::MODEL_CLASS;

        return new $modelClass;
    }
}
