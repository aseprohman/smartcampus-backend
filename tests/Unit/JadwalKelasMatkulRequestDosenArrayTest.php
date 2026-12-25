<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\StoreJadwalKelasMatkulRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\UpdateJadwalKelasMatkulRequest;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class JadwalKelasMatkulRequestDosenArrayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('dosen_staff', function (Blueprint $table): void {
            $table->increments('id');
            $table->softDeletes();
        });

        DB::table('dosen_staff')->insert([
            ['id' => 21],
            ['id' => 22],
        ]);
    }

    public function test_store_maps_id_dosen_array_separately_from_parent_attributes(): void
    {
        $request = $this->validatedRequest(new StoreJadwalKelasMatkulRequest, [
            'kelas' => 'A',
            'id_dosen' => [21, 22],
        ]);

        $data = $request->toData();

        self::assertSame([21, 22], $data->dosenIds);
        self::assertArrayNotHasKey('id_dosen', $data->attributes);
        self::assertSame('A', $data->attributes['kelas']);
    }

    public function test_store_accepts_null_program_kuliah_id(): void
    {
        $request = $this->validatedRequest(new StoreJadwalKelasMatkulRequest, [
            'id_program_kuliah' => null,
            'kelas' => 'A',
        ]);

        self::assertArrayNotHasKey('id_program_kuliah', $request->toData()->attributes);
    }

    public function test_update_distinguishes_omitted_and_empty_id_dosen_array(): void
    {
        $omitted = $this->validatedRequest(new UpdateJadwalKelasMatkulRequest, [
            'kelas' => 'B',
        ])->toData();
        $empty = $this->validatedRequest(new UpdateJadwalKelasMatkulRequest, [
            'id_dosen' => [],
        ])->toData();

        self::assertNull($omitted->dosenIds);
        self::assertSame([], $empty->dosenIds);
    }

    public function test_store_rejects_scalar_and_duplicate_id_dosen_values(): void
    {
        $scalarValidator = $this->validator(new StoreJadwalKelasMatkulRequest, [
            'id_dosen' => 21,
        ]);
        $duplicateValidator = $this->validator(new StoreJadwalKelasMatkulRequest, [
            'id_dosen' => [21, 21],
        ]);

        self::assertTrue($scalarValidator->fails());
        self::assertArrayHasKey('id_dosen', $scalarValidator->errors()->toArray());
        self::assertTrue($duplicateValidator->fails());
        self::assertArrayHasKey('id_dosen.0', $duplicateValidator->errors()->toArray());
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function validatedRequest(FormRequest $request, array $input): FormRequest
    {
        $request->merge($input);
        $validator = $this->validator($request, $input);

        self::assertFalse($validator->fails(), json_encode($validator->errors()->toArray()));
        $request->setValidator($validator);

        return $request;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function validator(FormRequest $request, array $input)
    {
        $request->merge($input);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');

        return $factory->make($request->all(), $request->rules());
    }
}
