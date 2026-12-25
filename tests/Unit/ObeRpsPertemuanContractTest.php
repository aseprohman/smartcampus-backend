<?php

namespace Tests\Unit;

use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRps;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\IndexObeRpsPertemuanRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\StoreObeRpsPertemuanRequest;
use App\Modules\Akademik\Presentation\Http\Requests\Kurikulum\UpdateObeRpsPertemuanRequest;
use App\Modules\Akademik\Presentation\Http\Resources\Kurikulum\ObeRpsPertemuanResource;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Validation\Factory;
use Tests\TestCase;

final class ObeRpsPertemuanContractTest extends TestCase
{
    public function test_store_and_update_accept_the_new_text_column_lengths(): void
    {
        $payload = [
            'minggu_ke' => 1,
            'materi' => str_repeat('a', 500),
            'metode' => str_repeat('b', 200),
            'aktivitas' => str_repeat('c', 500),
        ];

        $storeValidator = $this->validator()->make(
            $payload,
            (new StoreObeRpsPertemuanRequest)->rules(),
        );
        $updateValidator = $this->validator()->make(
            $payload,
            (new UpdateObeRpsPertemuanRequest)->rules(),
        );

        self::assertFalse($storeValidator->fails(), $storeValidator->errors()->toJson());
        self::assertFalse($updateValidator->fails(), $updateValidator->errors()->toJson());
    }

    public function test_requests_reject_values_exceeding_the_new_text_column_lengths(): void
    {
        $payload = [
            'minggu_ke' => 1,
            'materi' => 'Materi',
            'metode' => str_repeat('b', 201),
            'aktivitas' => str_repeat('c', 501),
        ];

        foreach ([
            (new StoreObeRpsPertemuanRequest)->rules(),
            (new UpdateObeRpsPertemuanRequest)->rules(),
            (new IndexObeRpsPertemuanRequest)->rules(),
        ] as $rules) {
            $validator = $this->validator()->make($payload, $rules);

            self::assertTrue($validator->fails());
            self::assertArrayHasKey('metode', $validator->errors()->toArray());
            self::assertArrayHasKey('aktivitas', $validator->errors()->toArray());
        }
    }

    public function test_index_search_uses_the_new_text_column_lengths(): void
    {
        $request = new IndexObeRpsPertemuanRequest;
        $valid = $this->validator()->make([
            'search_metode' => str_repeat('b', 200),
            'search_aktivitas' => str_repeat('c', 500),
        ], $request->rules());
        $invalid = $this->validator()->make([
            'search_metode' => str_repeat('b', 201),
            'search_aktivitas' => str_repeat('c', 501),
        ], $request->rules());

        self::assertFalse($valid->fails(), $valid->errors()->toJson());
        self::assertTrue($invalid->fails());
        self::assertArrayHasKey('search_metode', $invalid->errors()->toArray());
        self::assertArrayHasKey('search_aktivitas', $invalid->errors()->toArray());
    }

    public function test_update_data_preserves_explicit_null_for_nullable_columns(): void
    {
        $request = UpdateObeRpsPertemuanRequest::create('/', 'PUT', [
            'metode' => null,
            'aktivitas' => null,
            'estimasi_waktu' => null,
            'is_assesment' => null,
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails(), $validator->errors()->toJson());
        self::assertSame([
            'metode' => null,
            'aktivitas' => null,
            'estimasi_waktu' => null,
            'is_assesment' => null,
        ], $request->toData()->attributes);
    }

    public function test_store_data_omits_nulls_so_database_defaults_are_preserved(): void
    {
        $request = StoreObeRpsPertemuanRequest::create('/', 'POST', [
            'minggu_ke' => 1,
            'materi' => 'Kontrak kuliah',
            'is_assesment' => null,
        ]);
        $validator = $this->validator()->make($request->all(), $request->rules());
        $request->setValidator($validator);

        self::assertFalse($validator->fails(), $validator->errors()->toJson());
        self::assertSame([
            'minggu_ke' => 1,
            'materi' => 'Kontrak kuliah',
        ], $request->toData()->attributes);
    }

    public function test_write_requests_reject_parent_and_system_managed_fields(): void
    {
        $payload = [
            'id_obe_rps' => 99,
            'id' => 10,
            'created_at' => now()->toIso8601String(),
        ];

        foreach ([
            (new StoreObeRpsPertemuanRequest)->rules(),
            (new UpdateObeRpsPertemuanRequest)->rules(),
        ] as $rules) {
            $validator = $this->validator()->make($payload, $rules);

            self::assertTrue($validator->fails());
            self::assertArrayHasKey('id_obe_rps', $validator->errors()->toArray());
            self::assertArrayHasKey('id', $validator->errors()->toArray());
            self::assertArrayHasKey('created_at', $validator->errors()->toArray());
        }
    }

    public function test_requests_enforce_postgresql_numeric_ranges(): void
    {
        $payload = [
            'minggu_ke' => 32768,
            'estimasi_waktu' => 2147483648,
        ];

        foreach ([
            (new StoreObeRpsPertemuanRequest)->rules(),
            (new UpdateObeRpsPertemuanRequest)->rules(),
            (new IndexObeRpsPertemuanRequest)->rules(),
        ] as $rules) {
            $validator = $this->validator()->make($payload, $rules);

            self::assertTrue($validator->fails());
            self::assertArrayHasKey('minggu_ke', $validator->errors()->toArray());
            self::assertArrayHasKey('estimasi_waktu', $validator->errors()->toArray());
        }
    }

    public function test_model_casts_match_the_table_types(): void
    {
        $model = new ObeRpsPertemuan;
        $model->forceFill([
            'id_obe_rps' => '11',
            'minggu_ke' => '3',
            'estimasi_waktu' => '100',
            'is_assesment' => 1,
        ]);

        self::assertSame(11, $model->id_obe_rps);
        self::assertSame(3, $model->minggu_ke);
        self::assertSame(100, $model->estimasi_waktu);
        self::assertTrue($model->is_assesment);
    }

    public function test_obe_rps_exposes_the_inverse_pertemuan_relationship(): void
    {
        $relation = (new ObeRps)->obeRpsPertemuan();

        self::assertInstanceOf(HasMany::class, $relation);
        self::assertInstanceOf(ObeRpsPertemuan::class, $relation->getRelated());
        self::assertSame('id_obe_rps', $relation->getForeignKeyName());
    }

    public function test_resource_exposes_the_current_table_fields_with_casted_types(): void
    {
        $model = new ObeRpsPertemuan;
        $model->forceFill([
            'id' => 7,
            'id_obe_rps' => '11',
            'minggu_ke' => '3',
            'materi' => 'Audit struktur',
            'metode' => 'Diskusi',
            'aktivitas' => 'Studi kasus',
            'estimasi_waktu' => '100',
            'is_assesment' => 1,
        ]);

        $payload = ObeRpsPertemuanResource::make($model)->resolve(new Request);

        self::assertSame(11, $payload['id_obe_rps']);
        self::assertSame(3, $payload['minggu_ke']);
        self::assertSame('Audit struktur', $payload['materi']);
        self::assertSame('Diskusi', $payload['metode']);
        self::assertSame('Studi kasus', $payload['aktivitas']);
        self::assertSame(100, $payload['estimasi_waktu']);
        self::assertTrue($payload['is_assesment']);
        self::assertArrayNotHasKey('obeRps', $payload);
    }

    private function validator(): Factory
    {
        return Container::getInstance()->make('validator');
    }
}
