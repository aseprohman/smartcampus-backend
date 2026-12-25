<?php

namespace Tests\Unit;

use App\Modules\HR\Infrastructure\Eloquent\Profil\HrBiodata;
use App\Modules\HR\Presentation\Http\Resources\Profil\BiodataResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class HrBiodataResourceTest extends TestCase
{
    public function test_it_serializes_tgl_lahir_as_date_string(): void
    {
        $model = new HrBiodata();
        $model->forceFill([
            'id' => 19476,
            'nama_lengkap' => 'rina raisyalina',
            'tgl_lahir' => '2008-11-24',
        ]);

        $payload = BiodataResource::make($model)->resolve(new Request());

        self::assertSame('2008-11-24', $payload['tgl_lahir']);
    }
}
