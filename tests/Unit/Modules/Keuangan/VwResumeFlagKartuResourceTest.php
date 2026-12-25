<?php

namespace Tests\Unit\Modules\Keuangan;

use App\Modules\Keuangan\Infrastructure\Eloquent\Report\VwResumeFlagKartu;
use App\Modules\Keuangan\Presentation\Http\Resources\Report\VwResumeFlagKartuResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class VwResumeFlagKartuResourceTest extends TestCase
{
    public function test_it_combines_source_flags_with_unlock_overrides(): void
    {
        $model = new VwResumeFlagKartu();
        $model->forceFill([
            'id_mahasiswa_account' => 10,
            'id_mahasiswa' => 20,
            'id_tahun_akademik' => 30,
            'nim' => 'E1B200029',
            'nama' => 'ABDULA JALIL TAKU',
            'false_krs' => 1,
            'false_uts' => 1,
            'false_uas' => 0,
            'unlock_krs_id' => 99,
            'unlock_uts_id' => null,
            'unlock_uas_id' => null,
        ]);

        $resolved = VwResumeFlagKartuResource::make($model)->resolve(Request::create('/'));

        self::assertTrue($resolved['should_lock_krs']);
        self::assertFalse($resolved['is_locked_krs']);
        self::assertTrue($resolved['is_locked_uts']);
        self::assertFalse($resolved['is_locked_uas']);
        self::assertSame(99, $resolved['unlock_krs_id']);
    }
}
