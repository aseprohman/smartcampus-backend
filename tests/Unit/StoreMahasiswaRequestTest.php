<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Presentation\Http\Requests\Profil\StoreMahasiswaRequest;
use Illuminate\Contracts\Validation\Validator;
use Mockery;
use Tests\TestCase;

final class StoreMahasiswaRequestTest extends TestCase
{
    public function test_it_maps_nama_lengkap_separately_from_mahasiswa_attributes(): void
    {
        $input = [
            'nama_lengkap' => 'Asep Rohman',
            'nim' => 'MHS-001',
            'id_prodi' => 2,
            'id_prodi_kelas' => 3,
            'id_periode_masuk' => 4,
            'id_program_kuliah' => 998,
            'id_hr_biodata' => 999,
        ];
        $request = StoreMahasiswaRequest::create('/', 'POST', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('validated')->andReturn($input);
        $request->setValidator($validator);

        $data = $request->toData();

        self::assertSame('Asep Rohman', $data->namaLengkap);
        self::assertSame('MHS-001', $data->attributes['nim']);
        self::assertSame(3, $data->attributes['id_prodi_kelas']);
        self::assertSame(2, $data->attributes['id_prodi']);
        self::assertSame(4, $data->attributes['id_periode_masuk']);
        self::assertArrayNotHasKey('id_program_kuliah', $data->attributes);
        self::assertArrayNotHasKey('id_hr_biodata', $data->attributes);
        self::assertSame(['prohibited'], $request->rules()['id_program_kuliah']);
        self::assertSame(['prohibited'], $request->rules()['id_hr_biodata']);
        self::assertContains('required', $request->rules()['id_prodi_kelas']);
        self::assertContains('required', $request->rules()['id_periode_masuk']);
    }
}
