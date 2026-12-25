<?php

namespace Tests\Feature\Master;

use App\Core\Application\Support\Holidays\IndonesianHoliday;
use App\Core\Application\Support\Holidays\IndonesianHolidayProviderInterface;
use App\Core\Infrastructure\Database\DatabaseTransactionManager;
use App\Modules\Master\Application\Actions\SyncIndonesianHolidaysAction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class SyncIndonesianHolidaysActionTest extends TestCase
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

    public function test_it_upserts_and_restores_automatic_holidays(): void
    {
        DB::table('m_tgl_libur')->insert([
            'tanggal' => '2026-01-01',
            'keterangan' => 'Lama',
            'is_auto' => false,
            'is_active' => false,
            'deleted_at' => now(),
        ]);

        $provider = new class implements IndonesianHolidayProviderInterface
        {
            public function forYear(int $year): array
            {
                return [
                    new IndonesianHoliday('2026-01-01', 'Tahun Baru', 'holiday'),
                    new IndonesianHoliday('2026-03-20', 'Cuti Bersama', 'leave'),
                ];
            }
        };

        $result = (new SyncIndonesianHolidaysAction(
            $provider,
            new DatabaseTransactionManager(),
            null,
        ))->execute(2026);

        self::assertSame(['year' => 2026, 'fetched' => 2, 'created' => 1, 'updated' => 1], $result);
        $this->assertDatabaseHas('m_tgl_libur', [
            'tanggal' => '2026-01-01',
            'keterangan' => 'Tahun Baru',
            'is_auto' => true,
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }
}
