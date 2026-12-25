<?php

namespace Tests\Unit\Modules\Akademik;

use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwKontrakStudi;
use App\Modules\Akademik\Presentation\Http\Resources\KRS\VwKontrakStudiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class VwKontrakStudiResourceTest extends TestCase
{
    public function test_it_uses_final_flag_card_eligibility_instead_of_the_legacy_view_value(): void
    {
        $model = new VwKontrakStudi();
        $model->forceFill([
            'id_mahasiswa' => 20,
            'nim' => 'E1B200029',
            'boleh_krs' => false,
            'eligibility_krs' => true,
        ]);

        $resolved = VwKontrakStudiResource::make($model)->resolve(Request::create('/'));

        self::assertTrue($resolved['boleh_krs']);
    }
}
