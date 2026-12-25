<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Presentation\Http\Requests\Profil\UpdateMahasiswaRequest;
use Illuminate\Contracts\Validation\Validator;
use Mockery;
use Tests\TestCase;

final class UpdateMahasiswaRequestTest extends TestCase
{
    public function test_it_maps_program_kuliah_lookup_fields_and_rejects_direct_id(): void
    {
        $input = [
            'id_prodi' => 2,
            'id_prodi_kelas' => 3,
            'id_periode_masuk' => 4,
            'id_program_kuliah' => 998,
        ];
        $request = UpdateMahasiswaRequest::create('/', 'PUT', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('validated')->andReturn($input);
        $request->setValidator($validator);

        $data = $request->toData();

        self::assertSame(2, $data->attributes['id_prodi']);
        self::assertSame(3, $data->attributes['id_prodi_kelas']);
        self::assertSame(4, $data->attributes['id_periode_masuk']);
        self::assertArrayNotHasKey('id_program_kuliah', $data->attributes);
        self::assertSame(['prohibited'], $request->rules()['id_program_kuliah']);
        self::assertContains('required', $request->rules()['id_prodi']);
        self::assertContains('required', $request->rules()['id_prodi_kelas']);
        self::assertContains('required', $request->rules()['id_periode_masuk']);
    }
}
