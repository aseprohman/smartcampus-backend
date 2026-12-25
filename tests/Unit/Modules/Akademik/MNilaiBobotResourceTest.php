<?php

namespace Tests\Unit\Modules\Akademik;

use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use App\Modules\Akademik\Presentation\Http\Resources\Master\MNilaiBobotResource;
use App\Modules\Tenant\Infrastructure\Eloquent\Identitas\MProdi;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class MNilaiBobotResourceTest extends TestCase
{
    public function test_it_exposes_a_readable_program_study_label_without_relation_object(): void
    {
        $nilaiBobot = (new MNilaiBobot)->forceFill([
            'id' => 1,
            'grade' => 'A',
            'id_prodi' => 8,
        ]);
        $nilaiBobot->setRelation('prodi', (new MProdi)->forceFill([
            'prodi' => 'Sistem Informasi',
        ]));

        $resolved = MNilaiBobotResource::make($nilaiBobot)->resolve(Request::create('/'));

        self::assertSame('Sistem Informasi', $resolved['prodi_label']);
        self::assertArrayNotHasKey('prodi', $resolved);
    }
}
