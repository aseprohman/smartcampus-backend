<?php

namespace Tests\Unit;

use App\Core\Application\Exceptions\ValidationException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\Repositories\Master\EloquentProgramKuliahRepository;
use App\Modules\HR\Application\Services\Profil\HrBiodataMutationService;
use App\Modules\Mahasiswa\Application\Actions\Profil\CreateMahasiswaAction;
use App\Modules\Mahasiswa\Application\DTO\Profil\CreateMahasiswaData;
use App\Modules\Mahasiswa\Application\Services\Profil\MahasiswaMutationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class CreateMahasiswaWithBiodataActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('hr_biodata', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nama_lengkap', 100);
            $table->string('gender', 1)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nim', 30);
            $table->unsignedInteger('id_hr_biodata');
            $table->unsignedInteger('id_program_kuliah');
            $table->unsignedInteger('id_prodi');
            $table->unsignedInteger('id_prodi_kelas');
            $table->unsignedInteger('id_periode_masuk');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('program_kuliah', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_prodi');
            $table->unsignedInteger('id_prodi_kelas');
            $table->unsignedInteger('id_tahun_akademik');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_creates_biodata_and_uses_its_id_for_mahasiswa(): void
    {
        DB::table('program_kuliah')->insert([
            [
                'id' => 21,
                'id_prodi' => 2,
                'id_prodi_kelas' => 3,
                'id_tahun_akademik' => 4,
            ],
            [
                'id' => 22,
                'id_prodi' => 2,
                'id_prodi_kelas' => 9,
                'id_tahun_akademik' => 4,
            ],
        ]);

        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        $action = new CreateMahasiswaAction(
            $transactions,
            new MahasiswaMutationService,
            new HrBiodataMutationService,
            new EloquentProgramKuliahRepository,
        );

        $mahasiswa = $action->execute(
            new CreateMahasiswaData(
                attributes: [
                    'nim' => 'MHS-001',
                    'id_prodi' => 2,
                    'id_prodi_kelas' => 3,
                    'id_periode_masuk' => 4,
                ],
                namaLengkap: '  Asep Rohman  ',
            ),
            forcedAttributes: [
                'id_hr_biodata' => 999,
                'id_program_kuliah' => 998,
            ],
        );

        self::assertDatabaseHas('hr_biodata', [
            'id' => $mahasiswa->id_hr_biodata,
            'nama_lengkap' => 'Asep Rohman',
        ]);
        self::assertDatabaseHas('mahasiswa', [
            'id' => $mahasiswa->id,
            'id_hr_biodata' => $mahasiswa->id_hr_biodata,
            'id_program_kuliah' => 21,
            'id_prodi_kelas' => 3,
        ]);
    }

    public function test_it_rolls_back_biodata_when_mahasiswa_cannot_be_saved(): void
    {
        DB::table('program_kuliah')->insert([
            'id' => 21,
            'id_prodi' => 2,
            'id_prodi_kelas' => 3,
            'id_tahun_akademik' => 4,
        ]);

        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        $action = new CreateMahasiswaAction(
            $transactions,
            new MahasiswaMutationService,
            new HrBiodataMutationService,
            new EloquentProgramKuliahRepository,
        );

        try {
            $action->execute(new CreateMahasiswaData(
                attributes: [
                    'id_prodi' => 2,
                    'id_prodi_kelas' => 3,
                    'id_periode_masuk' => 4,
                ],
                namaLengkap: 'Asep Rohman',
            ));
        } catch (\Throwable) {
            self::assertDatabaseCount('hr_biodata', 0);
            self::assertDatabaseCount('mahasiswa', 0);

            return;
        }

        self::fail('Expected mahasiswa persistence to fail.');
    }

    public function test_it_rolls_back_biodata_when_program_kuliah_is_not_found(): void
    {
        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        $action = new CreateMahasiswaAction(
            $transactions,
            new MahasiswaMutationService,
            new HrBiodataMutationService,
            new EloquentProgramKuliahRepository,
        );

        try {
            $action->execute(new CreateMahasiswaData(
                attributes: [
                    'nim' => 'MHS-001',
                    'id_prodi' => 2,
                    'id_prodi_kelas' => 3,
                    'id_periode_masuk' => 4,
                ],
                namaLengkap: 'Asep Rohman',
            ));
        } catch (ValidationException $exception) {
            self::assertSame(422, $exception->statusCode());
            self::assertArrayHasKey('id_prodi', $exception->errors());
            self::assertArrayHasKey('id_prodi_kelas', $exception->errors());
            self::assertArrayHasKey('id_periode_masuk', $exception->errors());
            self::assertDatabaseCount('hr_biodata', 0);
            self::assertDatabaseCount('mahasiswa', 0);

            return;
        }

        self::fail('Expected program kuliah validation to fail.');
    }
}
