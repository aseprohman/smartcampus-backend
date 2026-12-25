<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Kalender;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Shared\Infrastructure\Eloquent\Documents\File;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class KalenderAkademik extends Model
{
    use InteractsWithIntegerKey, SoftDeletes;

    protected $table = 'kalender_akademik';

    protected $fillable = [
        'id_tahun_akademik', 'id_agenda_akademik', 'keterangan',
        'periode_start', 'periode_end', 'id_file_dokumen',
    ];

    protected function casts(): array
    {
        return [
            'id_tahun_akademik' => 'integer',
            'id_agenda_akademik' => 'integer',
            'id_file_dokumen' => 'integer',
            'periode_start' => 'date:Y-m-d',
            'periode_end' => 'date:Y-m-d',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(MTahunAkademik::class, 'id_tahun_akademik');
    }

    public function agendaAkademik(): BelongsTo
    {
        return $this->belongsTo(MAgendaAkademik::class, 'id_agenda_akademik');
    }

    public function fileDokumen(): BelongsTo
    {
        return $this->belongsTo(File::class, 'id_file_dokumen');
    }
}
