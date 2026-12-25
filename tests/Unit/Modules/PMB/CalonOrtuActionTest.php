<?php

namespace Tests\Unit\Modules\PMB;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\HR\Application\Services\Profil\HrBiodataMutationService;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use App\Modules\IAM\Application\Services\IamMongoLogService;
use App\Modules\PMB\Application\Actions\Register\StorePmbCalonOrtuAction;
use App\Modules\PMB\Application\DTO\Register\StoreCalonOrtuData;
use App\Modules\PMB\Infrastructure\Eloquent\Register\PmbCalon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

final class CalonOrtuActionTest extends TestCase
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
        Schema::create('pmb_calon', function (Blueprint $table): void {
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
        PmbCalon::flushEventListeners();

        parent::tearDown();
    }

    public function test_it_creates_and_links_parent_biodata_to_calon(): void
    {
        DB::table('pmb_calon')->insert(['id' => 17]);

        $result = $this->makeAction()->execute('17', new StoreCalonOrtuData(
            ayah: ['nama_lengkap' => '  Ayah Calon  ', 'gender' => 'L'],
            ibu: ['nama_lengkap' => 'Ibu Calon', 'gender' => 'P'],
            wali: ['nama_lengkap' => 'Wali Calon', 'gender' => 'L'],
        ), actorId: 'actor-1');

        self::assertDatabaseCount('hr_biodata', 3);
        self::assertDatabaseHas('pmb_calon', [
            'id' => 17,
            'id_hr_ortu_ayah' => $result->ayah->id,
            'id_hr_ortu_ibu' => $result->ibu->id,
            'id_hr_ortu_wali' => $result->wali?->id,
        ]);
        self::assertSame('Ayah Calon', $result->ayah->nama_lengkap);
    }

    public function test_it_updates_existing_parent_biodata_without_creating_orphans(): void
    {
        $ayahId = DB::table('hr_biodata')->insertGetId([
            'nama_lengkap' => 'Ayah Lama',
            'gender' => 'L',
        ]);
        $ibuId = DB::table('hr_biodata')->insertGetId([
            'nama_lengkap' => 'Ibu Lama',
            'gender' => 'P',
        ]);
        DB::table('pmb_calon')->insert([
            'id' => 17,
            'id_hr_ortu_ayah' => $ayahId,
            'id_hr_ortu_ibu' => $ibuId,
        ]);

        $this->makeAction()->execute('17', new StoreCalonOrtuData(
            ayah: ['nama_lengkap' => 'Ayah Baru', 'gender' => 'L'],
            ibu: ['nama_lengkap' => 'Ibu Baru', 'gender' => 'P'],
        ));

        self::assertDatabaseCount('hr_biodata', 2);
        self::assertDatabaseHas('hr_biodata', ['id' => $ayahId, 'nama_lengkap' => 'Ayah Baru']);
        self::assertDatabaseHas('hr_biodata', ['id' => $ibuId, 'nama_lengkap' => 'Ibu Baru']);
    }

    public function test_it_rolls_back_biodata_when_linking_calon_fails(): void
    {
        DB::table('pmb_calon')->insert(['id' => 17]);
        PmbCalon::saving(static function (): void {
            throw new RuntimeException('Simulated calon failure.');
        });

        try {
            $this->makeAction()->execute('17', new StoreCalonOrtuData(
                ayah: ['nama_lengkap' => 'Ayah', 'gender' => 'L'],
                ibu: ['nama_lengkap' => 'Ibu', 'gender' => 'P'],
            ));
        } catch (RuntimeException) {
            self::assertDatabaseCount('hr_biodata', 0);

            return;
        }

        self::fail('Expected calon update to fail.');
    }

    private function makeAction(): StorePmbCalonOrtuAction
    {
        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        return new StorePmbCalonOrtuAction(
            $transactions,
            new HrBiodataMutationService,
            new IamAuditLoggerService(new IamMongoLogService),
        );
    }
}
