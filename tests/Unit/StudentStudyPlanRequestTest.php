<?php

namespace Tests\Unit;

use App\Modules\Mahasiswa\Presentation\Http\Requests\SelfService\StudentStudyPlanRequest;
use Illuminate\Contracts\Validation\Validator;
use Mockery;
use Tests\TestCase;

final class StudentStudyPlanRequestTest extends TestCase
{
    public function test_it_requires_encrypted_student_key_and_active_academic_period_only(): void
    {
        $request = new StudentStudyPlanRequest;
        $periodRules = array_map(static fn (mixed $rule): string => (string) $rule, $request->rules()['id_tahun_akademik']);

        self::assertArrayHasKey('student_key', $request->rules());
        self::assertArrayNotHasKey('id_mahasiswa', $request->rules());
        self::assertContains('required', $periodRules);
        self::assertContains('integer', $periodRules);
        self::assertTrue(collect($periodRules)->contains(
            static fn (string $rule): bool => str_starts_with($rule, 'exists:vw_smt_aktif,id')
        ));
    }

    public function test_it_casts_validated_portal_variables(): void
    {
        $input = ['student_key' => 'key', 'id_tahun_akademik' => '55'];
        $request = StudentStudyPlanRequest::create('/', 'GET', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('validated')->andReturn($input);
        $request->setValidator($validator);

        self::assertSame(55, $request->academicPeriodId());
    }
}
