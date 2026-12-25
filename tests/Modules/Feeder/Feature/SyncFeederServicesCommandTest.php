<?php

namespace Tests\Modules\Feeder\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class SyncFeederServicesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('feeder.fastapi.base_url', 'http://fast-api.test');
        config()->set('feeder.fastapi.hmac_enabled', false);
    }

    public function test_command_maps_snapshot_to_auto_and_runs_catalog_order(): void
    {
        $analysisRequests = [];
        Http::fake(function (Request $request) use (&$analysisRequests) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 2,
                    'items' => [
                        $this->service(2, 'GetAlatTransportasi', 'ref'),
                        $this->service(1, 'GetAgama', 'ref'),
                    ],
                ]);
            }

            $analysisRequests[] = $request;

            return Http::response([
                'job_id' => 'analysis-job',
                'resume_id' => 'resume-id',
                'status' => 'QUEUED',
            ], 202);
        });

        $this->artisan('feeder:sync-services', [
            '--type' => 'ref',
            '--mode' => 'execute',
            '--source' => 'snapshot',
            '--no-wait' => true,
        ])
            ->expectsOutputToContain('[1/2] order=1 type=ref service=GetAgama source=snapshot')
            ->expectsOutputToContain('[2/2] order=2 type=ref service=GetAlatTransportasi source=snapshot')
            ->expectsOutputToContain('sync-services mode=execute completed total=2 succeeded=2 failed=0 skipped=0')
            ->assertSuccessful();

        $this->assertCount(2, $analysisRequests);
        $this->assertSame('GetAgama', $analysisRequests[0]['service_name']);
        $this->assertSame('auto', $analysisRequests[0]['source_mode']);
        $this->assertSame('GetAlatTransportasi', $analysisRequests[1]['service_name']);
    }

    public function test_command_maps_fresh_to_refresh_and_forwards_transaction_year(): void
    {
        Http::fake(function (Request $request) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 1,
                    'items' => [$this->service(33, 'GetListKelasKuliah', 'trx')],
                ]);
            }

            return Http::response([
                'job_id' => 'analysis-job',
                'resume_id' => 'resume-id',
                'status' => 'QUEUED',
            ], 202);
        });

        $this->artisan('feeder:sync-services', [
            '--type' => 'trx',
            '--mode' => 'execute',
            '--source' => 'fresh',
            '--tahun' => '2024',
            '--no-wait' => true,
        ])->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url()
            === 'http://fast-api.test/feder/sync-analyses'
            && $request['service_name'] === 'GetListKelasKuliah'
            && $request['source_mode'] === 'refresh'
            && $request['tahun'] === 2024);
    }

    public function test_transaction_type_requires_period_before_calling_fastapi(): void
    {
        Http::fake();

        $this->artisan('feeder:sync-services', [
            '--type' => 'trx',
            '--mode' => 'execute',
            '--source' => 'snapshot',
        ])
            ->expectsOutputToContain(
                '--tahun or both --tahun-start and --tahun-end are required for type=trx.'
            )
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_transaction_services_finish_all_years_before_next_dependency(): void
    {
        $analysisRuns = [];
        Http::fake(function (Request $request) use (&$analysisRuns) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 2,
                    'items' => [
                        $this->service(40, 'GetKRSMahasiswa', 'trx'),
                        $this->service(33, 'GetListKelasKuliah', 'trx'),
                    ],
                ]);
            }
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $analysisRuns[] = [$request['tahun'], $request['service_name']];
                $index = count($analysisRuns);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'QUEUED',
                ], 202);
            }
            if (str_contains($request->url(), '/sync-jobs/')) {
                $index = count($analysisRuns);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'SUCCEEDED',
                    'progress' => [],
                ]);
            }

            $index = count($analysisRuns);

            return Http::response([
                'resume_id' => "resume-{$index}",
                'status' => 'READY',
                'analysis' => [],
            ]);
        });

        $this->artisan('feeder:sync-services', [
            '--type' => 'trx',
            '--mode' => 'view',
            '--source' => 'snapshot',
            '--tahun-start' => '2023',
            '--tahun-end' => '2024',
        ])->assertSuccessful();

        $this->assertSame([
            [2023, 'GetListKelasKuliah'],
            [2024, 'GetListKelasKuliah'],
            [2023, 'GetKRSMahasiswa'],
            [2024, 'GetKRSMahasiswa'],
        ], $analysisRuns);
    }

    public function test_failed_service_stops_remaining_years_and_dependent_services(): void
    {
        $analysisRuns = [];
        Http::fake(function (Request $request) use (&$analysisRuns) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 2,
                    'items' => [
                        $this->service(33, 'GetListKelasKuliah', 'trx'),
                        $this->service(40, 'GetKRSMahasiswa', 'trx'),
                    ],
                ]);
            }
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $analysisRuns[] = [$request['tahun'], $request['service_name']];

                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'QUEUED',
                ], 202);
            }
            if (str_contains($request->url(), '/sync-jobs/')) {
                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'FAILED',
                    'progress' => ['failed' => 1],
                ]);
            }

            return Http::response([], 500);
        });

        $this->artisan('feeder:sync-services', [
            '--type' => 'trx',
            '--mode' => 'execute',
            '--source' => 'snapshot',
            '--tahun-start' => '2023',
            '--tahun-end' => '2024',
        ])
            ->expectsOutputToContain(
                'Service GetListKelasKuliah did not complete successfully.'
            )
            ->expectsOutputToContain(
                'sync-services mode=execute completed total=4 succeeded=0 failed=1 skipped=3'
            )
            ->assertFailed();

        $this->assertSame([
            [2023, 'GetListKelasKuliah'],
        ], $analysisRuns);
    }

    public function test_active_matching_job_is_followed_and_next_service_continues(): void
    {
        $analysisRuns = [];
        Http::fake(function (Request $request) use (&$analysisRuns) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 2,
                    'items' => [
                        $this->service(1, 'GetAgama', 'ref'),
                        $this->service(2, 'GetAlatTransportasi', 'ref'),
                    ],
                ]);
            }
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $service = (string) $request['service_name'];
                $analysisRuns[] = $service;
                if ($service === 'GetAgama') {
                    return Http::response([
                        'detail' => [
                            'message' => 'Target table m_ref_data is locked.',
                            'active_job_id' => 'active-agama',
                        ],
                    ], 409);
                }

                return Http::response([
                    'job_id' => 'analysis-transport',
                    'resume_id' => 'resume-transport',
                    'status' => 'QUEUED',
                ], 202);
            }
            if (
                $request->url()
                === 'http://fast-api.test/feder/sync-jobs/active-agama'
            ) {
                return Http::response([
                    'job_id' => 'active-agama',
                    'job_kind' => 'ANALYZE',
                    'service_name' => 'GetAgama',
                    'resume_id' => 'resume-agama',
                    'source_mode' => 'auto',
                    'sync_period' => null,
                    'status' => 'SUCCEEDED',
                    'progress' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 12,
                        'failed' => 0,
                    ],
                ]);
            }
            if (
                $request->url()
                === 'http://fast-api.test/feder/sync-jobs/analysis-transport'
            ) {
                return Http::response([
                    'job_id' => 'analysis-transport',
                    'job_kind' => 'ANALYZE',
                    'service_name' => 'GetAlatTransportasi',
                    'resume_id' => 'resume-transport',
                    'sync_period' => null,
                    'status' => 'SUCCEEDED',
                    'progress' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 8,
                        'failed' => 0,
                    ],
                ]);
            }
            if (str_contains($request->url(), '/sync-resumes/resume-agama')) {
                return Http::response([
                    'resume_id' => 'resume-agama',
                    'status' => 'READY',
                    'analysis' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 12,
                        'failed' => 0,
                    ],
                ]);
            }
            if (str_contains($request->url(), '/sync-resumes/resume-transport')) {
                return Http::response([
                    'resume_id' => 'resume-transport',
                    'status' => 'READY',
                    'analysis' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 8,
                        'failed' => 0,
                    ],
                ]);
            }

            return Http::response([], 500);
        });

        $this->artisan('feeder:sync-services', [
            '--type' => 'ref',
            '--mode' => 'execute',
            '--source' => 'snapshot',
        ])
            ->expectsOutputToContain(
                'analysis is locked; following active job_id=active-agama.'
            )
            ->expectsOutputToContain(
                'sync-services mode=execute completed total=2 succeeded=2 failed=0 skipped=0'
            )
            ->assertSuccessful();

        $this->assertSame([
            'GetAgama',
            'GetAlatTransportasi',
        ], $analysisRuns);
    }

    public function test_transaction_service_without_period_runs_once_and_ignores_year_range(): void
    {
        $analysisRequests = [];
        Http::fake(function (Request $request) use (&$analysisRequests) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                $service = $this->service(
                    30,
                    'GetListDosen',
                    'trx',
                );
                $service['requires_sync_period'] = false;

                return Http::response([
                    'total' => 1,
                    'items' => [$service],
                ]);
            }
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $analysisRequests[] = $request;

                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'QUEUED',
                ], 202);
            }
            if (str_contains($request->url(), '/sync-jobs/')) {
                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'SUCCEEDED',
                    'progress' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                    ],
                ]);
            }

            return Http::response([
                'resume_id' => 'resume-1',
                'status' => 'READY',
                'analysis' => [
                    'candidate_insert' => 0,
                    'candidate_update' => 0,
                ],
            ]);
        });

        $this->artisan('feeder:sync-services', [
            '--type' => 'trx',
            '--mode' => 'execute',
            '--source' => 'snapshot',
            '--tahun-start' => '2003',
            '--tahun-end' => '2025',
        ])
            ->expectsOutputToContain(
                'period=not-required; academic-year parameters ignored for this service.'
            )
            ->expectsOutputToContain(
                'sync-services mode=execute completed total=1 succeeded=1 failed=0 skipped=0'
            )
            ->assertSuccessful();

        $this->assertCount(1, $analysisRequests);
        $this->assertSame(
            'GetListDosen',
            $analysisRequests[0]['service_name'],
        );
        $this->assertFalse(isset($analysisRequests[0]['tahun']));
    }

    public function test_view_mode_runs_analysis_without_execution(): void
    {
        Http::fakeSequence()
            ->push([
                'total' => 1,
                'items' => [$this->service(1, 'GetAgama', 'ref', 'm_ref_data')],
            ])
            ->push([
                'job_id' => 'analysis-job',
                'resume_id' => 'resume-id',
                'status' => 'QUEUED',
            ], 202)
            ->push([
                'job_id' => 'analysis-job',
                'resume_id' => 'resume-id',
                'status' => 'SUCCEEDED',
                'progress' => [
                    'candidate_insert' => 2,
                    'candidate_update' => 1,
                    'unchanged' => 3,
                    'failed' => 0,
                ],
            ])
            ->push([
                'resume_id' => 'resume-id',
                'status' => 'READY',
                'analysis' => [
                    'candidate_insert' => 2,
                    'candidate_update' => 1,
                    'unchanged' => 3,
                    'failed' => 0,
                ],
            ]);

        $this->artisan('feeder:sync-services', [
            '--type' => 'ref',
            '--mode' => 'view',
            '--source' => 'snapshot',
        ])
            ->expectsOutputToContain('analysis status=SUCCEEDED insert=2 update=1 unchanged=3 failed=0')
            ->expectsOutputToContain('sync-services mode=view completed total=1 succeeded=1 failed=0 skipped=0')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url()
            === 'http://fast-api.test/feder/sync-analyses'
            && $request['service_name'] === 'GetAgama'
            && $request['source_mode'] === 'auto');
        Http::assertNotSent(fn (Request $request): bool => $request->url()
            === 'http://fast-api.test/feder/sync-jobs');
    }

    /**
     * @return array<string, mixed>
     */
    private function service(
        int $order,
        string $name,
        string $type,
        string $table = '',
    ): array
    {
        return [
            'order' => $order,
            'service_name' => $name,
            'type' => $type,
            'sync_scope' => $type === 'ref' ? 'MASTER' : 'TRANSACTION',
            'mapping_version' => 'test',
            'requires_sync_period' => $type === 'trx',
            'requires_single_period' => false,
            'dependency_order' => $order,
            'dependencies' => [],
            'targets' => $table === ''
                ? []
                : [['table' => $table, 'upsert_keys' => ['id_feeder']]],
        ];
    }
}
