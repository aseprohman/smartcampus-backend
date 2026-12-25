<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Presentation\Http\Requests\UpdateFeederConfigurationRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateFeederConfigurationRequestTest extends TestCase
{
    public function test_accepts_named_feeder_configuration_fields(): void
    {
        $request = UpdateFeederConfigurationRequest::create('/api/feeder/configuration', 'PUT', [
            'feeder_url' => 'https://feeder.example.test/ws/live2.php',
            'feeder_username' => 'operator',
        ]);

        $validator = Validator::make($request->all(), $request->rules());

        self::assertFalse($validator->fails());
    }

    public function test_rejects_unsupported_url_scheme(): void
    {
        $request = UpdateFeederConfigurationRequest::create('/api/feeder/configuration', 'PUT', [
            'feeder_url' => 'file:///etc/passwd',
        ]);

        $validator = Validator::make($request->all(), $request->rules());

        self::assertTrue($validator->fails());
    }
}
