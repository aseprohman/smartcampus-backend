<?php

namespace Tests\Unit;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\Actions\Jadwal\CreateJadwalKelasMatkulAction;
use App\Modules\Akademik\Application\Actions\Jadwal\UpdateJadwalKelasMatkulAction;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateJadwalKelasMatkulData;
use App\Modules\Akademik\Application\DTO\Jadwal\UpdateJadwalKelasMatkulData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class JadwalKelasMatkulDosenUpsertActionTest extends TestCase
{
    private CreateJadwalKelasMatkulAction $createAction;

    private UpdateJadwalKelasMatkulAction $updateAction;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('jadwal_kelas_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_program_kuliah')->nullable();
            $table->integer('id_prodi')->nullable();
            $table->integer('id_prodi_kelas')->nullable();
            $table->integer('id_tahun_akademik')->nullable();
            $table->string('kelas', 20)->nullable();
            $table->string('id_dosen')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('jadwal_kelas_dosen', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_jadwal_kelas_matkul');
            $table->integer('id_dosen');
            $table->boolean('is_primary')->default(true);
            $table->boolean('is_upload')->default(false);
            $table->string('id_aktivitas_mengajar')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };
        $service = new JadwalKelasMatkulMutationService;

        $this->createAction = new CreateJadwalKelasMatkulAction($transactions, $service);
        $this->updateAction = new UpdateJadwalKelasMatkulAction($transactions, $service);
    }

    public function test_create_uses_program_kuliah_id_from_request(): void
    {
        $model = $this->createAction->execute(new CreateJadwalKelasMatkulData(
            attributes: [
                'id_program_kuliah' => 91,
                'id_prodi' => 7,
                'id_prodi_kelas' => 3,
                'id_tahun_akademik' => 102,
            ],
        ));

        self::assertSame(91, $model->id_program_kuliah);
        self::assertSame(102, $model->id_tahun_akademik);
    }

    public function test_create_allows_null_program_kuliah_id(): void
    {
        $model = $this->createAction->execute(new CreateJadwalKelasMatkulData(
            attributes: [
                'id_program_kuliah' => null,
                'id_prodi' => 7,
                'id_prodi_kelas' => 3,
                'id_tahun_akademik' => 102,
            ],
        ));

        self::assertNull($model->id_program_kuliah);
    }

    public function test_create_persists_parent_and_upserts_dosen_assignments(): void
    {
        $model = $this->createAction->execute(new CreateJadwalKelasMatkulData(
            attributes: ['kelas' => 'A'],
            dosenIds: [21, 22],
        ));

        self::assertSame('A', $model->kelas);
        self::assertNull($model->id_dosen);
        self::assertSame(
            [21, 22],
            $model->jadwalKelasDosen->sortBy('id_dosen')->pluck('id_dosen')->all(),
        );
    }

    public function test_update_replaces_assignments_and_restores_soft_deleted_match(): void
    {
        $model = $this->createAction->execute(new CreateJadwalKelasMatkulData(
            attributes: ['kelas' => 'A'],
            dosenIds: [21, 22],
        ));
        $firstAssignmentId = (int) $model->jadwalKelasDosen->firstWhere('id_dosen', 21)->id;

        $updated = $this->updateAction->execute(
            (string) $model->id,
            new UpdateJadwalKelasMatkulData(dosenIds: [22, 23]),
        );

        self::assertSame([22, 23], $updated->jadwalKelasDosen->sortBy('id_dosen')->pluck('id_dosen')->all());
        self::assertTrue(JadwalKelasDosen::onlyTrashed()->where('id_dosen', 21)->exists());

        $restored = $this->updateAction->execute(
            (string) $model->id,
            new UpdateJadwalKelasMatkulData(dosenIds: [21, 22]),
        );

        self::assertSame([21, 22], $restored->jadwalKelasDosen->sortBy('id_dosen')->pluck('id_dosen')->all());
        self::assertSame($firstAssignmentId, (int) $restored->jadwalKelasDosen->firstWhere('id_dosen', 21)->id);
    }

    public function test_update_omission_preserves_assignments_and_empty_array_clears_them(): void
    {
        $model = $this->createAction->execute(new CreateJadwalKelasMatkulData(
            dosenIds: [21, 22],
        ));

        $preserved = $this->updateAction->execute(
            (string) $model->id,
            new UpdateJadwalKelasMatkulData(attributes: ['kelas' => 'B']),
        );
        self::assertSame([21, 22], $preserved->jadwalKelasDosen->sortBy('id_dosen')->pluck('id_dosen')->all());

        $cleared = $this->updateAction->execute(
            (string) $model->id,
            new UpdateJadwalKelasMatkulData(dosenIds: []),
        );
        self::assertCount(0, $cleared->jadwalKelasDosen);
        self::assertSame(2, JadwalKelasDosen::onlyTrashed()->count());
    }
}
