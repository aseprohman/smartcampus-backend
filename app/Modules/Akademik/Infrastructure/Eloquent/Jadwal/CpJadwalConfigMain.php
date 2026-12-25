<?php

namespace App\Modules\Akademik\Infrastructure\Eloquent\Jadwal;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Core\Shared\Traits\InteractsWithIntegerKey;

class CpJadwalConfigMain extends Model
{
    use InteractsWithIntegerKey;


    protected $table = 'cp_jadwal_config_main';

    protected $fillable = ['key_config', 'value_char', 'value_int', 'value_bool', 'value_jam', 'value_date', 'label'];

    protected $hidden = [];

    protected function casts(): array
    {
        return [
            'value_bool' => 'boolean',
            'value_date' => 'date',
        ];
    }


}