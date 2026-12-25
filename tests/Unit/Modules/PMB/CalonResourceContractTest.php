<?php

namespace Tests\Unit\Modules\PMB;

use App\Modules\HR\Infrastructure\Eloquent\Profil\HrBiodata;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalon;
use App\Modules\PMB\Presentation\Http\Resources\Register\CalonResource;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use Illuminate\Http\Request;
use Tests\TestCase;

final class CalonResourceContractTest extends TestCase
{
    public function test_it_exposes_relation_labels_and_biodata_for_detail_ui(): void
    {
        $model = (new PmbCalon)->forceFill([
            'id' => 17,
            'nomor' => 'PMB-0017',
            'nama_lengkap' => 'Calon Mahasiswa',
            'id_hr_biodata' => 7,
            'id_hr_ortu_ayah' => 8,
            'id_hr_ortu_ibu' => 9,
        ]);
        $model->setRelation('prodi', (new MProdi)->forceFill([
            'id' => 3,
            'kode' => 'IF',
            'prodi' => 'Informatika',
        ]));
        $model->setRelation('hrBiodata', (new HrBiodata)->forceFill([
            'id' => 7,
            'nama_lengkap' => 'Calon Mahasiswa',
        ]));
        $model->setRelation('hrOrtuAyah', (new HrBiodata)->forceFill([
            'id' => 8,
            'nama_lengkap' => 'Ayah Calon',
        ]));
        $model->setRelation('hrOrtuIbu', (new HrBiodata)->forceFill([
            'id' => 9,
            'nama_lengkap' => 'Ibu Calon',
        ]));

        $resolved = CalonResource::make($model)->resolve(Request::create('/'));

        self::assertSame('Informatika', $resolved['prodi']);
        self::assertSame('Calon Mahasiswa', $resolved['hrBiodata']['nama_lengkap']);
        self::assertSame('Ayah Calon', $resolved['ayah']['nama_lengkap']);
        self::assertSame('Ibu Calon', $resolved['ibu']['nama_lengkap']);
        self::assertNull($resolved['wali']);
    }
}
