<?php

namespace Tests\Unit\Modules\Mahasiswa;

use App\Modules\Mahasiswa\Presentation\Http\Requests\SelfService\StudentAcademicRecordRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StudentAcademicRecordRequestTest extends TestCase
{
    public function test_it_exposes_validated_academic_period_and_pagination_criteria(): void
    {
        $request = $this->validateRequest([
            'student_key' => 'encrypted-student-key',
            'id_tahun_akademik' => 12,
            'page' => 2,
            'per_page' => 25,
            'sort_order' => 'desc',
        ]);

        self::assertSame(12, $request->academicPeriodId());
        self::assertSame(12, $request->summaryCriteria(77)['filters']['id_tahun_akademik']);
        self::assertSame(77, $request->summaryCriteria(77)['filters']['id_mahasiswa']);
        self::assertSame(2, $request->nilaiMatkulCriteria()->page);
    }

    /** @param array<string, mixed> $input */
    private function validateRequest(array $input): StudentAcademicRecordRequest
    {
        $request = StudentAcademicRecordRequest::create('/', 'GET', $input);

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
