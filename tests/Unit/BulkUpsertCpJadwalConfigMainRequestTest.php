<?php

namespace Tests\Unit;

use App\Modules\Akademik\Presentation\Http\Requests\Jadwal\BulkUpsertCpJadwalConfigMainRequest;
use Illuminate\Container\Container;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Validator;
use Tests\TestCase;

final class BulkUpsertCpJadwalConfigMainRequestTest extends TestCase
{
    public function test_it_accepts_rows_and_maps_only_sent_value_fields(): void
    {
        $request = BulkUpsertCpJadwalConfigMainRequest::create('/', 'POST', [
            'rows' => [
                ['id' => 3, 'value_jam' => '18:00:0'],
                ['id' => 6, 'value_int' => 92],
                ['id' => 19, 'value_int' => 2],
                ['id' => 22, 'value_int' => 10],
            ],
        ]);
        $request->setValidator($this->validatorFor($request));

        $rows = $request->toData();

        self::assertCount(4, $rows);
        self::assertSame(3, $rows[0]->id);
        self::assertSame(['value_jam' => '18:00:00'], $rows[0]->attributes);
        self::assertSame(['value_int' => 92], $rows[1]->attributes);
    }

    public function test_value_fields_are_optional(): void
    {
        $request = BulkUpsertCpJadwalConfigMainRequest::create('/', 'POST', [
            'rows' => [
                ['id' => 1],
            ],
        ]);

        $validator = $this->validatorFor($request);

        self::assertFalse($validator->fails());
    }

    public function test_it_rejects_a_root_array_without_rows_wrapper(): void
    {
        $request = BulkUpsertCpJadwalConfigMainRequest::create('/', 'POST', [
            ['id' => 1, 'value_int' => 50],
        ]);

        $validator = $this->validatorFor($request);

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('rows', $validator->errors()->toArray());
    }

    public function test_it_rejects_duplicate_ids(): void
    {
        $request = BulkUpsertCpJadwalConfigMainRequest::create('/', 'POST', [
            'rows' => [
                ['id' => 1, 'value_int' => 50],
                ['id' => 1, 'value_int' => 60],
            ],
        ]);

        $validator = $this->validatorFor($request);

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('rows.0.id', $validator->errors()->toArray());
        self::assertArrayHasKey('rows.1.id', $validator->errors()->toArray());
    }

    private function validatorFor(BulkUpsertCpJadwalConfigMainRequest $request): Validator
    {
        /** @var Factory $factory */
        $factory = Container::getInstance()->make('validator');

        return $factory->make($request->all(), $request->rules());
    }
}
