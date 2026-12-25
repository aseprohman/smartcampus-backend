<?php

namespace Tests\Unit;

use App\Core\Application\Exceptions\ValidationException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\Repositories\Master\EloquentProgramKuliahRepository;
use App\Modules\Mahasiswa\Application\Actions\Profil\UpdateMahasiswaAction;
use App\Modules\Mahasiswa\Application\DTO\Profil\UpdateMahasiswaData;
use App\Modules\Mahasiswa\Application\Services\Profil\MahasiswaMutationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class UpdateMahasiswaProgramKuliahActionTest extends TestCase
{
    private UpdateMahasiswaAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nim', 30);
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
        DB::table('mahasiswa')->insert([
            'id' => 10,
            'nim' => 'MHS-001',
            'id_program_kuliah' => 21,
            'id_prodi' => 2,
            'id_prodi_kelas' => 3,
            'id_periode_masuk' => 4,
        ]);

        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        $this->action = new UpdateMahasiswaAction(
            $transactions,
            new MahasiswaMutationService,
            new EloquentProgramKuliahRepository,
        );
    }

    public function test_it_recalculates_program_kuliah_and_saves_prodi_kelas(): void
    {
        $mahasiswa = $this->action->execute('10', new UpdateMahasiswaData([
            'id_prodi' => 2,
            'id_prodi_kelas' => 9,
            'id_periode_masuk' => 4,
        ]));

        self::assertSame(9, $mahasiswa->id_prodi_kelas);
        self::assertSame(22, $mahasiswa->id_program_kuliah);
        self::assertDatabaseHas('mahasiswa', [
            'id' => 10,
            'id_prodi_kelas' => 9,
            'id_program_kuliah' => 22,
        ]);
    }

    public function test_it_rolls_back_update_when_program_kuliah_is_not_found(): void
    {
        try {
            $this->action->execute('10', new UpdateMahasiswaData([
                'id_prodi' => 2,
                'id_prodi_kelas' => 99,
                'id_periode_masuk' => 4,
            ]));
        } catch (ValidationException $exception) {
            self::assertSame(422, $exception->statusCode());
            self::assertDatabaseHas('mahasiswa', [
                'id' => 10,
                'id_prodi_kelas' => 3,
                'id_program_kuliah' => 21,
            ]);

            return;
        }

        self::fail('Expected program kuliah validation to fail.');
    }
}
