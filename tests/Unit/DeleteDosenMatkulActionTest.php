<?php

namespace Tests\Unit;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\Actions\Dosen\DeleteDosenMatkulAction;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class DeleteDosenMatkulActionTest extends TestCase
{
    private DeleteDosenMatkulAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('dosen_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('id_dosen');
            $table->integer('id_matkul');
            $table->timestamps();
        });
        Schema::create('dosen_staff', function (Blueprint $table): void {
            $table->increments('id');
            $table->softDeletes();
        });
        Schema::create('m_matkul', function (Blueprint $table): void {
            $table->increments('id');
            $table->softDeletes();
        });

        $transactions = new class implements TransactionManagerInterface
        {
            public function run(callable $callback): mixed
            {
                return DB::transaction($callback);
            }
        };

        $this->action = new DeleteDosenMatkulAction($transactions);
    }

    public function test_it_deletes_all_records_by_id_matkul_instead_of_primary_key(): void
    {
        DosenMatkul::query()->insert([
            ['id' => 10, 'id_dosen' => 63, 'id_matkul' => 2852],
            ['id' => 11, 'id_dosen' => 180, 'id_matkul' => 2852],
            ['id' => 2852, 'id_dosen' => 200, 'id_matkul' => 9999],
        ]);

        $deleted = $this->action->execute('2852');

        self::assertSame([10, 11], $deleted->pluck('id')->all());
        self::assertSame(0, DosenMatkul::query()->where('id_matkul', 2852)->count());
        self::assertTrue(DosenMatkul::query()->whereKey(2852)->exists());
    }

    public function test_it_throws_not_found_when_id_matkul_has_no_assignments(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->action->execute('2852');
    }
}
