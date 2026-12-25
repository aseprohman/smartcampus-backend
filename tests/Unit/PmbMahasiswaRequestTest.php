<?php

namespace Tests\Unit;

use App\Modules\PMB\Presentation\Http\Requests\Register\IndexCalonDokumenRequest;
use App\Modules\PMB\Presentation\Http\Requests\Register\IndexSekolahRequest;
use App\Modules\PMB\Presentation\Http\Requests\Register\StoreCalonDokumenRequest;
use App\Modules\PMB\Presentation\Http\Requests\Register\StoreSekolahRequest;
use App\Modules\PMB\Presentation\Http\Requests\Register\UpdateCalonDokumenRequest;
use App\Modules\PMB\Presentation\Http\Requests\Register\UpdateSekolahRequest;
use Illuminate\Contracts\Validation\Validator;
use Mockery;
use Tests\TestCase;

final class PmbMahasiswaRequestTest extends TestCase
{
    public function test_store_and_update_requests_validate_id_mahasiswa(): void
    {
        foreach ([
            new StoreCalonDokumenRequest,
            new UpdateCalonDokumenRequest,
            new StoreSekolahRequest,
            new UpdateSekolahRequest,
        ] as $request) {
            $rules = array_map(static fn (mixed $rule): string => (string) $rule, $request->rules()['id_mahasiswa']);

            self::assertContains('sometimes', $rules);
            self::assertContains('nullable', $rules);
            self::assertContains('integer', $rules);
            self::assertTrue(collect($rules)->contains(
                static fn (string $rule): bool => str_starts_with($rule, 'exists:mahasiswa,id')
            ));
        }
    }

    public function test_index_requests_map_id_mahasiswa_filter(): void
    {
        foreach ([new IndexCalonDokumenRequest, new IndexSekolahRequest] as $request) {
            $input = ['id_mahasiswa' => 49653];
            $request->initialize($input);
            $validator = Mockery::mock(Validator::class);
            $validator->shouldReceive('validated')->andReturn($input);
            $request->setValidator($validator);

            self::assertSame(49653, $request->toData()->filters['id_mahasiswa']);
            self::assertContains('integer', $request->rules()['id_mahasiswa']);
        }
    }

    public function test_store_requests_require_id_pmb_calon_in_payload(): void
    {
        foreach ([new StoreCalonDokumenRequest, new StoreSekolahRequest] as $request) {
            $rules = array_map(static fn (mixed $rule): string => (string) $rule, $request->rules()['id_pmb_calon']);

            self::assertContains('required', $rules);
            self::assertContains('integer', $rules);
            self::assertTrue(collect($rules)->contains(
                static fn (string $rule): bool => str_starts_with($rule, 'exists:pmb_calon,id')
            ));
        }
    }

    public function test_update_requests_accept_optional_id_pmb_calon_in_payload(): void
    {
        foreach ([new UpdateCalonDokumenRequest, new UpdateSekolahRequest] as $request) {
            $rules = array_map(static fn (mixed $rule): string => (string) $rule, $request->rules()['id_pmb_calon']);

            self::assertContains('sometimes', $rules);
            self::assertContains('integer', $rules);
            self::assertTrue(collect($rules)->contains(
                static fn (string $rule): bool => str_starts_with($rule, 'exists:pmb_calon,id')
            ));
        }
    }
}
