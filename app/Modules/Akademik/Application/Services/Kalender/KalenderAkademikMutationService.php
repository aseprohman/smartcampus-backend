<?php

namespace App\Modules\Akademik\Application\Services\Kalender;

use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use Illuminate\Database\Eloquent\Model;

final class KalenderAkademikMutationService
{
    private const FILLABLE = ['id_tahun_akademik', 'id_agenda_akademik', 'keterangan', 'periode_start', 'periode_end', 'id_file_dokumen'];

    public function makeFilled(array $attributes): KalenderAkademik
    {
        return $this->fill(new KalenderAkademik(), $attributes);
    }

    public function fill(Model $model, array $attributes): KalenderAkademik
    {
        foreach (self::FILLABLE as $field) {
            if (array_key_exists($field, $attributes)) {
                $model->{$field} = is_string($attributes[$field]) ? trim($attributes[$field]) : $attributes[$field];
            }
        }

        return $model;
    }
}
