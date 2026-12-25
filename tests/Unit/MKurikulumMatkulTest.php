<?php

namespace Tests\Unit;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\MKurikulumMatkulResource;
use Illuminate\Http\Request;
use Tests\TestCase;

final class MKurikulumMatkulTest extends TestCase
{
    public function test_label_uses_related_matkul_label(): void
    {
        $matkul = new MMatkul([
            'kode' => 'IF101',
            'nama_matkul_ind' => 'Algoritma',
        ]);
        $kurikulumMatkul = new MKurikulumMatkul;
        $kurikulumMatkul->setRelation('matkul', $matkul);

        self::assertSame('IF101 - Algoritma', $kurikulumMatkul->label);
    }

    public function test_label_is_null_when_related_matkul_is_missing(): void
    {
        $kurikulumMatkul = new MKurikulumMatkul;
        $kurikulumMatkul->setRelation('matkul', null);

        self::assertNull($kurikulumMatkul->label);
    }

    public function test_matkul_relation_includes_soft_deleted_records(): void
    {
        $relation = (new MKurikulumMatkul)->matkul();

        self::assertStringNotContainsString('deleted_at', $relation->toSql());
    }

    public function test_with_pengajar_scope_adds_aggregated_lecturer_subquery(): void
    {
        $sql = MKurikulumMatkul::query()->withPengajar()->toSql();

        self::assertStringContainsString('string_agg', $sql);
        self::assertStringContainsString('dosen_matkul', $sql);
        self::assertStringContainsString('dosen_staff', $sql);
        self::assertStringContainsString('hr_biodata', $sql);
    }

    public function test_resource_serializes_pengajar_as_text(): void
    {
        $model = new MKurikulumMatkul;
        $model->forceFill([
            'id' => 1,
            'pengajar' => 'Dosen Satu, Dosen Dua',
        ]);

        $payload = MKurikulumMatkulResource::make($model)->resolve(new Request);

        self::assertSame('Dosen Satu, Dosen Dua', $payload['pengajar']);
    }
}
