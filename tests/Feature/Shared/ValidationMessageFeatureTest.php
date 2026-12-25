<?php

namespace Tests\Feature\Shared;

use Tests\TestCase;

final class ValidationMessageFeatureTest extends TestCase
{
    public function test_api_validation_error_uses_human_readable_indonesian_message(): void
    {
        $response = $this->getJson('/api/shared/preview/invalid-token?mode=salah');

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'mode harus salah satu dari: ori, thumb')
            ->assertJsonPath('errors.mode.0', 'mode harus salah satu dari: ori, thumb');
    }
}
