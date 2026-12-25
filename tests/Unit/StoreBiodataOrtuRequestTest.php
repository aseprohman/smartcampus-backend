<?php

namespace Tests\Unit;

use App\Modules\HR\Presentation\Http\Requests\Profil\StoreBiodataOrtuRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Mockery;
use Tests\TestCase;

final class StoreBiodataOrtuRequestTest extends TestCase
{
    public function test_it_maps_ayah_ibu_and_optional_wali_to_data(): void
    {
        $input = [
            'id_mahasiswa' => 49653,
            'ayah' => [
                'nama_lengkap' => '  Ayah  ',
                'tempat_lahir' => null,
            ],
            'ibu' => [
                'nama_lengkap' => 'Ibu',
            ],
            'wali' => [
                'nama_lengkap' => 'Wali',
                'gender' => 'P',
            ],
        ];
        $request = StoreBiodataOrtuRequest::create('/', 'POST', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('validated')->andReturn($input);
        $request->setValidator($validator);

        $data = $request->toData();

        self::assertSame(49653, $data->idMahasiswa);
        self::assertSame('  Ayah  ', $data->ayah['nama_lengkap']);
        self::assertSame('L', $data->ayah['gender']);
        self::assertSame('P', $data->ibu['gender']);
        self::assertSame('P', $data->wali['gender']);
    }

    public function test_it_accepts_payload_without_wali(): void
    {
        $input = [
            'id_mahasiswa' => 49653,
            'ayah' => ['nama_lengkap' => 'Ayah'],
            'ibu' => ['nama_lengkap' => 'Ibu'],
        ];
        $request = StoreBiodataOrtuRequest::create('/', 'POST', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('validated')->andReturn($input);
        $request->setValidator($validator);

        self::assertNull($request->toData()->wali);
        self::assertContains('sometimes', $request->rules()['wali']);
    }

    public function test_it_rejects_wali_without_nama_lengkap(): void
    {
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->softDeletes();
        });
        Schema::create('m_ref_data', function (Blueprint $table): void {
            $table->increments('id');
            $table->softDeletes();
        });
        DB::table('mahasiswa')->insert(['id' => 49653]);

        $input = [
            'id_mahasiswa' => 49653,
            'ayah' => ['nama_lengkap' => 'Ayah'],
            'ibu' => ['nama_lengkap' => 'Ibu'],
            'wali' => [],
        ];
        $request = StoreBiodataOrtuRequest::create('/', 'POST', $input);
        $validator = ValidatorFacade::make($input, $request->rules());

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('wali', $validator->errors()->toArray());
    }
}
