<?php

namespace Tests\Unit\Modules\Mahasiswa;

use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexMahasiswaKonversiNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexMahasiswaKonversiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexStudiTranskripNilaiRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Penilaian\IndexStudiTranskripRequest;
use Illuminate\Container\Container;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StudentTranscriptKeyRequestTest extends TestCase
{
    public function test_operator_transcript_requests_accept_the_student_key_boundary(): void
    {
        $transcriptRequest = $this->validateRequest(new IndexStudiTranskripRequest, [
            'student_key' => 'encrypted-student-key',
        ]);
        $courseRequest = $this->validateRequest(new IndexStudiTranskripNilaiRequest, [
            'student_key' => 'encrypted-student-key',
        ]);

        self::assertSame('encrypted-student-key', $transcriptRequest->studentKey());
        self::assertSame('encrypted-student-key', $courseRequest->studentKey());
        self::assertArrayNotHasKey('id_mahasiswa', $transcriptRequest->toData()->filters);
        self::assertArrayNotHasKey('id_mahasiswa', $courseRequest->toData()->filters);
    }

    public function test_operator_conversion_requests_accept_the_student_key_boundary(): void
    {
        $conversionRequest = $this->validateRequest(new IndexMahasiswaKonversiRequest, [
            'student_key' => 'encrypted-student-key',
        ]);
        $courseRequest = $this->validateRequest(new IndexMahasiswaKonversiNilaiRequest, [
            'student_key' => 'encrypted-student-key',
        ]);

        self::assertSame('encrypted-student-key', $conversionRequest->studentKey());
        self::assertSame('encrypted-student-key', $courseRequest->studentKey());
        self::assertArrayNotHasKey('id_mahasiswa', $conversionRequest->toData()->filters);
    }

    /** @param array<string, mixed> $input */
    private function validateRequest(FormRequest $request, array $input): FormRequest
    {
        $request->initialize($input);

        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');
        $validator = $factory->make($request->all(), $request->rules());

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $request->setValidator($validator);

        return $request;
    }
}
