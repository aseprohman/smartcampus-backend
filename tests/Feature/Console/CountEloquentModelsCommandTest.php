<?php

namespace Tests\Feature\Console;

use Tests\TestCase;

final class CountEloquentModelsCommandTest extends TestCase
{
    public function test_command_prints_total_from_fixture_directory(): void
    {
        $fixturePath = base_path('tests/Fixtures/EloquentCount');

        $this->artisan('core:module:eloquent:count', ['--path' => $fixturePath])
            ->expectsOutputToContain('Total Eloquent models: 2')
            ->assertExitCode(0);
    }

    public function test_command_can_output_json(): void
    {
        $fixturePath = base_path('tests/Fixtures/EloquentCount');

        $this->artisan('core:module:eloquent:count', ['--path' => $fixturePath, '--json' => true])
            ->expectsOutputToContain('"total": 2')
            ->assertExitCode(0);
    }

    public function test_command_returns_failure_when_path_is_missing(): void
    {
        $this->artisan('core:module:eloquent:count', ['--path' => 'tests/Fixtures/DoesNotExist'])
            ->expectsOutputToContain('Path scan tidak ditemukan atau bukan direktori')
            ->assertExitCode(1);
    }
}
