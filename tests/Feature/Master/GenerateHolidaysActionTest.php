<?php

namespace Tests\Feature\Master;

use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Master\Application\Actions\GenerateHolidaysAction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class GenerateHolidaysActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Schema::create('m_tgl_libur', function (Blueprint $table): void {
            $table->increments('id');
            $table->date('tanggal')->unique();
            $table->string('keterangan')->nullable();
            $table->boolean('is_auto')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_it_generates_single_range_and_weekday_holidays_idempotently(): void
    {
        $action = new GenerateHolidaysAction(new DatabaseTransactionManager());
        $base = ['tanggal' => null, 'tanggal_mulai' => null, 'tanggal_selesai' => null, 'tahun' => null, 'hari' => null, 'keterangan' => 'Libur lokal'];

        $action->execute([...$base, 'mode' => 'tanggal', 'tanggal' => '2026-01-02']);
        $action->execute([...$base, 'mode' => 'rentang', 'tanggal_mulai' => '2026-01-03', 'tanggal_selesai' => '2026-01-05']);
        $result = $action->execute([...$base, 'mode' => 'hari', 'tahun' => 2026, 'hari' => 1]);

        self::assertSame(52, $result['generated']);
        $this->assertDatabaseHas('m_tgl_libur', ['tanggal' => '2026-01-02']);
        $this->assertDatabaseHas('m_tgl_libur', ['tanggal' => '2026-01-05']);
        self::assertSame(55, DB::table('m_tgl_libur')->count());
    }
}
