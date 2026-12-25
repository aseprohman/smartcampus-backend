<?php

namespace Tests\Unit;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalGeneratorService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class JadwalGeneratorServiceTest extends TestCase
{
    private JadwalGeneratorService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('python.base_url', 'http://fastapi.test');
        config()->set('jadwal.generator.retry_times', 0);
        $this->service = new JadwalGeneratorService;
    }

    public function test_prepare_config_posts_without_parameters_and_returns_payload(): void
    {
        Http::fake([
            'http://fastapi.test/akademik/jadwal/prepare-config' => Http::response(['prepared' => true]),
        ]);

        self::assertSame(['prepared' => true], $this->service->prepareConfig('request-123'));

        Http::assertSent(fn ($request): bool => $request->url() === 'http://fastapi.test/akademik/jadwal/prepare-config'
            && $request->method() === 'POST'
            && $request->data() === []
            && $request->hasHeader('X-Request-Id', 'request-123'));
    }

    public function test_prepare_program_kuliah_forwards_validated_identifiers(): void
    {
        Http::fake([
            'http://fastapi.test/akademik/jadwal/prepare-program-kuliah' => Http::response(['prepared' => 12]),
        ]);

        self::assertSame(['prepared' => 12], $this->service->prepareProgramKuliah([
            'id_program_kuliah' => 12,
            'id_tahun_akademik' => 57,
        ]));

        Http::assertSent(fn ($request): bool => $request['id_program_kuliah'] === 12
            && $request['id_tahun_akademik'] === 57);
    }

    public function test_generate_jadwal_forwards_commit_payload_and_returns_upstream_data(): void
    {
        $payload = [
            'id_program_kuliah' => [215, 227, 214, 212, 223, 219, 221],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ];
        $upstreamData = [
            'status' => 'success',
            'generated' => 42,
        ];
        $expectedPayload = array_merge($payload, [
            'allow_partial' => false,
            'priority' => 'SEMESTER_ASC',
        ]);

        Http::fake([
            'http://fastapi.test/akademik/jadwal/commit' => Http::response($upstreamData),
        ]);

        self::assertSame(
            $upstreamData,
            $this->service->generateJadwal(
                $payload,
                'request-generate-123',
            ),
        );

        Http::assertSent(fn ($request): bool => $request->url() === 'http://fastapi.test/akademik/jadwal/commit'
            && $request->method() === 'POST'
            && $request->data() === $expectedPayload
            && $request->hasHeader('X-Request-Id', 'request-generate-123'));
    }

    public function test_preview_jadwal_forwards_preview_payload_and_returns_upstream_data(): void
    {
        $payload = [
            'id_program_kuliah' => [215, 227, 214, 212, 223, 219, 221],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ];
        $upstreamData = [
            'status' => 'success',
            'preview' => [['id_program_kuliah' => 215]],
        ];
        $expectedPayload = array_merge($payload, [
            'allow_partial' => false,
            'priority' => 'SEMESTER_ASC',
        ]);

        Http::fake([
            'http://fastapi.test/akademik/jadwal/estimate' => Http::response($upstreamData),
        ]);

        self::assertSame(
            $upstreamData,
            $this->service->previewJadwal($payload, 'request-preview-123'),
        );

        Http::assertSent(fn ($request): bool => $request->url() === 'http://fastapi.test/akademik/jadwal/estimate'
            && $request->method() === 'POST'
            && $request->data() === $expectedPayload
            && $request->hasHeader('X-Request-Id', 'request-preview-123'));
    }

    public function test_upstream_conflict_preserves_business_error_details(): void
    {
        config()->set('jadwal.generator.retry_times', 1);

        $detail = [
            'message' => 'Generator did not produce a valid solution; nothing was persisted',
            'status' => 'INFEASIBLE',
            'summary' => [
                'requirements' => 306,
                'candidates' => 0,
                'assignments' => 0,
            ],
            'violations' => [[
                'rule_code' => 'MAX_DAILY_SKS_PER_CLASS_GROUP',
                'message' => 'Beban 82 SKS melebihi kapasitas maksimum 45 SKS per minggu',
                'context' => [
                    'id_program_kuliah' => 217,
                    'required_sks' => 82,
                    'maximum_weekly_sks' => 45,
                ],
            ]],
        ];

        Http::fake([
            '*' => Http::response(['detail' => $detail], 409),
        ]);

        try {
            $this->service->generateJadwal($this->generatorPayload());
            self::fail('Expected ApiException was not thrown.');
        } catch (ApiException $exception) {
            self::assertSame(409, $exception->statusCode());
            self::assertSame(ErrorCode::BUSINESS_RULE_VIOLATION->value, $exception->errorCode());
            self::assertSame($detail['message'], $exception->getMessage());
            self::assertSame($detail, $exception->errors());
            self::assertSame($detail['violations'], $exception->errors()['violations']);
        }
    }

    public function test_upstream_validation_error_preserves_status_and_details(): void
    {
        config()->set('jadwal.generator.retry_times', 1);

        $detail = [
            'message' => 'The submitted schedule parameters are invalid.',
            'violations' => [['field' => 'id_tahun_akademik', 'message' => 'Invalid academic year.']],
        ];

        Http::fake([
            '*' => Http::response(['detail' => $detail], 422),
        ]);

        try {
            $this->service->previewJadwal($this->generatorPayload());
            self::fail('Expected ApiException was not thrown.');
        } catch (ApiException $exception) {
            self::assertSame(422, $exception->statusCode());
            self::assertSame(ErrorCode::VALIDATION_ERROR->value, $exception->errorCode());
            self::assertSame($detail['message'], $exception->getMessage());
            self::assertSame($detail, $exception->errors());
        }
    }

    public function test_connection_exception_is_mapped_to_service_unavailable(): void
    {
        Http::fake([
            '*' => static fn () => throw new ConnectionException('Internal connection detail.'),
        ]);

        $this->assertServiceUnavailable(fn (): array => $this->service->prepareConfig());
    }

    public function test_upstream_service_unavailable_remains_service_unavailable(): void
    {
        Http::fake([
            '*' => Http::response(['detail' => 'Internal upstream detail.'], 503),
        ]);

        $this->assertServiceUnavailable(fn (): array => $this->service->prepareProgramKuliah([
            'id_program_kuliah' => 12,
            'id_tahun_akademik' => 57,
        ]));
    }

    public function test_malformed_upstream_response_is_mapped_to_service_unavailable(): void
    {
        Http::fake([
            '*' => Http::response('not-json', 200, ['Content-Type' => 'text/plain']),
        ]);

        $this->assertServiceUnavailable(fn (): array => $this->service->previewJadwal($this->generatorPayload()));
    }

    /** @return array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool} */
    private function generatorPayload(): array
    {
        return [
            'id_program_kuliah' => [215, 227],
            'id_tahun_akademik' => 55,
            'replace_existing' => false,
        ];
    }

    /** @param  callable(): array<string, mixed>  $callback */
    private function assertServiceUnavailable(callable $callback): void
    {
        try {
            $callback();
            self::fail('Expected ApiException was not thrown.');
        } catch (ApiException $exception) {
            self::assertSame(503, $exception->statusCode());
            self::assertSame(ErrorCode::SERVICE_UNAVAILABLE->value, $exception->errorCode());
            self::assertSame('Schedule generator service is unavailable.', $exception->getMessage());
            self::assertSame([], $exception->errors());
        }
    }
}
