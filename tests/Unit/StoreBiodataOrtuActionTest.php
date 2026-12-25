<?php

namespace Tests\Unit;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\HR\Application\Actions\Profil\StoreBiodataOrtuAction;
use App\Modules\HR\Application\DTO\Profil\StoreBiodataOrtuData;
use App\Modules\HR\Application\Services\Profil\HrBiodataMutationService;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use App\Modules\Mahasiswa\Infrastructure\Eloquent\Profil\Mahasiswa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

final class StoreBiodataOrtuActionTest extends TestCase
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
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('gender', 1);
            $table->unsignedInteger('id_ref_agama')->nullable();
            $table->unsignedInteger('id_ref_jenis_identitas')->nullable();
            $table->string('nomor_identitas', 50)->nullable();
            $table->unsignedInteger('id_jenjang_pendidikan')->nullable();
            $table->unsignedInteger('id_ref_pekerjaan')->nullable();
            $table->unsignedInteger('id_range_penghasilan')->nullable();
            $table->string('social_whatsapp', 20)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('mahasiswa', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_hr_ortu_ayah')->nullable();
            $table->unsignedInteger('id_hr_ortu_ibu')->nullable();
            $table->unsignedInteger('id_hr_ortu_wali')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Mahasiswa::flushEventListeners();

        parent::tearDown();
    }

    public function test_it_creates_parent_biodata_and_links_them_to_mahasiswa(): void
    {
        DB::table('mahasiswa')->insert(['id' => 49653]);
        $action = $this->makeAction();

        $result = $action->execute(new StoreBiodataOrtuData(
            idMahasiswa: 49653,
            ayah: ['nama_lengkap' => '  Ayah  ', 'gender' => 'L'],
            ibu: ['nama_lengkap' => 'Ibu', 'gender' => 'P'],
            wali: ['nama_lengkap' => 'Wali', 'gender' => 'P'],
        ), actorId: 'actor-1');

        self::assertDatabaseCount('hr_biodata', 3);
        self::assertDatabaseHas('hr_biodata', [
            'id' => $result->ayah->id,
            'nama_lengkap' => 'Ayah',
            'gender' => 'L',
        ]);
        self::assertDatabaseHas('mahasiswa', [
            'id' => 49653,
            'id_hr_ortu_ayah' => $result->ayah->id,
            'id_hr_ortu_ibu' => $result->ibu->id,
            'id_hr_ortu_wali' => $result->wali->id,
        ]);
    }

    public function test_it_does_not_create_or_replace_wali_when_wali_is_omitted(): void
    {
        $existingWaliId = DB::table('hr_biodata')->insertGetId([
            'nama_lengkap' => 'Wali Lama',
            'gender' => 'L',
        ]);
        DB::table('mahasiswa')->insert([
            'id' => 49653,
            'id_hr_ortu_wali' => $existingWaliId,
        ]);
        $action = $this->makeAction();

        $result = $action->execute(new StoreBiodataOrtuData(
            idMahasiswa: 49653,
            ayah: ['nama_lengkap' => 'Ayah', 'gender' => 'L'],
            ibu: ['nama_lengkap' => 'Ibu', 'gender' => 'P'],
        ));

        self::assertNull($result->wali);
        self::assertDatabaseCount('hr_biodata', 3);
        self::assertDatabaseHas('mahasiswa', [
            'id' => 49653,
            'id_hr_ortu_wali' => $existingWaliId,
        ]);
    }

    public function test_it_rolls_back_all_biodata_when_mahasiswa_update_fails(): void
    {
        DB::table('mahasiswa')->insert(['id' => 49653]);
        Mahasiswa::saving(static function (): void {
            throw new RuntimeException('Simulated mahasiswa failure.');
        });
        $action = $this->makeAction();

        try {
            $action->execute(new StoreBiodataOrtuData(
                idMahasiswa: 49653,
                ayah: ['nama_lengkap' => 'Ayah', 'gender' => 'L'],
                ibu: ['nama_lengkap' => 'Ibu', 'gender' => 'P'],
            ));
        } catch (RuntimeException) {
            self::assertDatabaseCount('hr_biodata', 0);
            self::assertDatabaseHas('mahasiswa', [
                'id' => 49653,
                'id_hr_ortu_ayah' => null,
                'id_hr_ortu_ibu' => null,
            ]);

            return;
        }

        self::fail('Expected mahasiswa update to fail.');
    }

    private function makeAction(): StoreBiodataOrtuAction
    {
        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        return new StoreBiodataOrtuAction(
            $transactions,
            new HrBiodataMutationService,
            new IamAuditLoggerService(new IamMongoLogService),
        );
    }
}
