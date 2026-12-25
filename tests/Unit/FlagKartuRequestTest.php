<?php

namespace Tests\Unit;

use App\Modules\Keuangan\Presentation\Http\Requests\Report\FlagKartuRequest;
use Illuminate\Contracts\Validation\Validator;
use Mockery;
use Tests\TestCase;

final class FlagKartuRequestTest extends TestCase
{
    public function test_it_maps_grid_search_aliases_to_flag_kartu_filters(): void
    {
        $input = [
            'search_id_prodi' => 4,
            'search_id_periode_masuk' => 52,
            'search_nim' => 'C1B250043',
            'search_nama' => 'aa',
        ];
        $request = FlagKartuRequest::create('/', 'GET', $input);
        $validator = Mockery::mock(Validator::class);
        $validator->shouldReceive('safe')->andReturn(new class($input)
        {
            /** @param array<string, mixed> $input */
            public function __construct(private array $input) {}

            /** @param list<string> $keys @return array<string, mixed> */
            public function only(array $keys): array
            {
                return array_intersect_key($this->input, array_flip($keys));
            }
        });
        $validator->shouldReceive('validated')->andReturnUsing(
            static fn (?string $key = null, mixed $default = null): mixed => $key === null ? $input : ($input[$key] ?? $default)
        );
        $request->setValidator($validator);

        self::assertSame([
            'id_prodi' => 4,
            'id_periode_masuk' => 52,
            'nim' => 'C1B250043',
            'nama' => 'aa',
        ], $request->toCriteria()['filters']);
    }
}
