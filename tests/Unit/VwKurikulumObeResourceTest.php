<?php

namespace Tests\Unit;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumObe;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\VwKurikulumObeResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class VwKurikulumObeResourceTest extends TestCase
{
    public function test_it_serializes_total_sks_as_an_integer(): void
    {
        $model = new VwKurikulumObe;
        $model->forceFill([
            'id' => 1,
            'total_sks' => '144',
        ]);

        $payload = VwKurikulumObeResource::make($model)->resolve(new Request);

        self::assertSame(144, $payload['total_sks']);
    }
}
