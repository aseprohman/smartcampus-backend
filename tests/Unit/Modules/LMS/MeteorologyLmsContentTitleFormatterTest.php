<?php

namespace Tests\Unit\Modules\LMS;

use App\Modules\LMS\Application\Services\Bootstrap\MeteorologyLmsContentTitleFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MeteorologyLmsContentTitleFormatterTest extends TestCase
{
    #[DataProvider('materials')]
    public function test_formats_material_as_a_short_content_description(string $material, string $expected): void
    {
        $title = (new MeteorologyLmsContentTitleFormatter)->format($material);

        self::assertSame($expected, $title);
        self::assertLessThanOrEqual(75, mb_strlen($title));
    }

    /** @return array<string, array{string, string}> */
    public static function materials(): array
    {
        return [
            'removes case-study and outcome detail' => [
                'Kajian kasus: analisis unsur cuaca dari AWS dan observasi permukaan Bandung. Fokus ME2001-CPMK01: Menjelaskan struktur atmosfer.',
                'Analisis unsur cuaca dari AWS dan observasi permukaan Bandung',
            ],
            'truncates on a word boundary' => [
                'Kajian kasus: evaluasi konsistensi tekanan, suhu, kelembapan, angin, dan curah hujan harian. Fokus ME2001-CPMK01: Menjelaskan unsur cuaca.',
                'Evaluasi konsistensi tekanan, suhu, kelembapan, angin, dan curah hujan',
            ],
            'provides a safe fallback' => [
                '   ',
                'Materi pembelajaran',
            ],
            'does not leave a dangling conjunction' => [
                'Kajian kasus: pengaruh aerosol, kelembapan, dan stabilitas terhadap visibilitas serta presipitasi. Fokus ME2002-CPMK01: Menjelaskan proses atmosfer.',
                'Pengaruh aerosol, kelembapan, dan stabilitas terhadap visibilitas',
            ],
        ];
    }
}
