<?php

namespace Tests\Unit\Modules\Mahasiswa;

use App\Modules\Mahasiswa\Presentation\Http\Resources\Dashboard\MahasiswaDashboardResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class MahasiswaDashboardResourceTest extends TestCase
{
    public function test_it_exposes_only_the_student_dashboard_contract(): void
    {
        $payload = [
            'as_of' => '2026-08-02T10:00:00+07:00',
            'student' => [],
            'academic_period' => null,
            'academics' => [],
            'finance' => null,
            'agendas' => [],
            'internal_debug' => 'must-not-leak',
        ];

        $resolved = MahasiswaDashboardResource::make($payload)
            ->resolve(Request::create('/api/mahasiswa/me/dashboard'));

        self::assertSame(
            ['as_of', 'student', 'academic_period', 'academics', 'finance', 'agendas'],
            array_keys($resolved),
        );
        self::assertArrayNotHasKey('internal_debug', $resolved);
    }
}
