<?php

namespace Tests\Feature\Akademik\Master;

use App\Modules\Akademik\Application\Repositories\Master\EloquentMTahunAkademikRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class MTahunAkademikRepositorySortTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('m_tahun_akademik', function (Blueprint $table): void {
            $table->increments('id');
            $table->smallInteger('tahun_1');
            $table->smallInteger('tahun_2');
            $table->string('jenis');
            $table->boolean('is_active')->default(false);
            $table->string('id_feeder')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_default_sort_uses_year_descending_and_semester_ascending(): void
    {
        $now = now();
        DB::table('m_tahun_akademik')->insert([
            ['tahun_1' => 2023, 'tahun_2' => 2024, 'jenis' => 'Pendek', 'created_at' => $now, 'updated_at' => $now],
            ['tahun_1' => 2024, 'tahun_2' => 2025, 'jenis' => 'Genap', 'created_at' => $now, 'updated_at' => $now],
            ['tahun_1' => 2023, 'tahun_2' => 2024, 'jenis' => 'Ganjil', 'created_at' => $now, 'updated_at' => $now],
            ['tahun_1' => 2024, 'tahun_2' => 2025, 'jenis' => 'Pendek', 'created_at' => $now, 'updated_at' => $now],
            ['tahun_1' => 2024, 'tahun_2' => 2025, 'jenis' => 'Ganjil', 'created_at' => $now, 'updated_at' => $now],
            ['tahun_1' => 2023, 'tahun_2' => 2024, 'jenis' => 'Genap', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $items = (new EloquentMTahunAkademikRepository)
            ->paginate(perPage: 100, page: 1)
            ->getCollection()
            ->map(static fn ($item): array => [(int) $item->tahun_1, (string) $item->jenis])
            ->all();

        self::assertSame([
            [2024, 'Ganjil'],
            [2024, 'Genap'],
            [2024, 'Pendek'],
            [2023, 'Ganjil'],
            [2023, 'Genap'],
            [2023, 'Pendek'],
        ], $items);
    }
}
