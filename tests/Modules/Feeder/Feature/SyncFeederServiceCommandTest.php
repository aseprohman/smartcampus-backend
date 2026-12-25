<?php

namespace Tests\Modules\Feeder\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class SyncFeederServiceCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('feeder.fastapi.base_url', 'http://fast-api.test');
        config()->set('feeder.fastapi.poll_interval_ms', 0);
        config()->set('feeder.fastapi.max_wait_seconds', 5);
        config()->set('feeder.fastapi.hmac_enabled', false);
    }

    public function test_command_analyzes_then_executes_ready_resume_with_year(): void
    {
        Http::fakeSequence()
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
                    'candidate_update' => 3,
                    'unchanged' => 4,
                    'failed' => 0,
                ],
            ])
            ->push([
                'resume_id' => 'resume-id',
                'status' => 'READY',
                'analysis' => [
                    'candidate_insert' => 2,
                    'candidate_update' => 3,
                    'unchanged' => 4,
                    'failed' => 0,
                ],
            ])
            ->push([
                'job_id' => 'execution-job',
                'status' => 'QUEUED',
            ], 202)
            ->push([
                'job_id' => 'execution-job',
                'status' => 'SUCCEEDED',
                'progress' => [
                    'inserted' => 2,
                    'updated' => 3,
                    'unchanged' => 4,
                    'failed' => 0,
                ],
            ]);

        $this->artisan('feeder:sync', [
            'service' => 'GetAktivitasKuliahMahasiswa',
            '--tahun' => '2024',
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain('analysis status=SUCCEEDED insert=2 update=3 unchanged=4 failed=0')
            ->expectsOutputToContain('resume READY insert=2 update=3 unchanged=4 failed=0')
            ->expectsOutputToContain('execution status=SUCCEEDED insert=2 update=3 unchanged=4 failed=0')
            ->assertSuccessful();

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://fast-api.test/feder/sync-analyses'
                && $request['service_name'] === 'GetAktivitasKuliahMahasiswa'
                && $request['tahun'] === 2024;
        });
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://fast-api.test/feder/sync-jobs'
                && $request['resume_id'] === 'resume-id';
        });
    }

    public function test_command_submits_one_job_for_the_requested_year(): void
    {
        $analysisYears = [];
        Http::fake(function (Request $request) use (&$analysisYears) {
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $analysisYears[] = $request['tahun'];
                $index = count($analysisYears);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'QUEUED',
                ], 202);
            }
            if (str_contains($request->url(), '/sync-jobs/')) {
                $index = count($analysisYears);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'SUCCEEDED',
                    'progress' => [],
                ]);
            }

            $index = count($analysisYears);

            return Http::response([
                'resume_id' => "resume-{$index}",
                'status' => 'READY',
                'analysis' => [],
            ]);
        });

        $this->artisan('feeder:sync', [
            'service' => 'GetAktivitasKuliahMahasiswa',
            '--tahun' => '2024',
            '--analyze-only' => true,
            '--skip-dependency-warning' => true,
        ])->assertSuccessful();

        $this->assertSame([2024], $analysisYears);
    }

    public function test_command_skips_execution_when_analysis_has_no_changes(): void
    {
        Http::fakeSequence()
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
                    'candidate_insert' => 0,
                    'candidate_update' => 0,
                    'unchanged' => 25,
                    'failed' => 0,
                ],
            ])
            ->push([
                'resume_id' => 'resume-id',
                'status' => 'READY',
                'analysis' => [
                    'candidate_insert' => 0,
                    'candidate_update' => 0,
                    'unchanged' => 25,
                    'failed' => 0,
                ],
            ]);

        $this->artisan('feeder:sync', [
            'service' => 'GetAktivitasKuliahMahasiswa',
            '--tahun' => '2024',
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain(
                'execution skipped: analysis contains no insert or update.'
            )
            ->assertSuccessful();

        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'http://fast-api.test/feder/sync-jobs');
    }

    public function test_command_attaches_to_matching_active_analysis_job(): void
    {
        Http::fake(function (Request $request) {
            if (
                $request->method() === 'POST'
                && $request->url() === 'http://fast-api.test/feder/sync-analyses'
            ) {
                return Http::response([
                    'detail' => [
                        'message' => 'Target table mahasiswa is locked.',
                        'active_job_id' => 'active-analysis-job',
                    ],
                ], 409);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-jobs/active-analysis-job'
            ) {
                return Http::response([
                    'job_id' => 'active-analysis-job',
                    'job_kind' => 'ANALYZE',
                    'service_name' => 'GetDataLengkapMahasiswaProdi',
                    'resume_id' => 'active-resume',
                    'source_mode' => 'auto',
                    'sync_period' => ['tahun' => 2003],
                    'status' => 'SUCCEEDED',
                    'progress' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 123,
                        'failed' => 0,
                    ],
                ]);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-resumes/active-resume'
            ) {
                return Http::response([
                    'resume_id' => 'active-resume',
                    'status' => 'READY',
                    'analysis' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 123,
                        'failed' => 0,
                    ],
                ]);
            }

            return Http::response([], 500);
        });

        $this->artisan('feeder:sync', [
            'service' => 'GetDataLengkapMahasiswaProdi',
            '--tahun' => '2003',
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain(
                'analysis is locked; following active job_id=active-analysis-job.'
            )
            ->expectsOutputToContain(
                'analysis attached job_id=active-analysis-job resume_id=active-resume'
            )
            ->expectsOutputToContain(
                'execution skipped: analysis contains no insert or update.'
            )
            ->assertSuccessful();

        Http::assertSentCount(3);
    }

    public function test_command_waits_for_unrelated_active_job_then_retries_submission(): void
    {
        $analysisSubmissions = 0;
        Http::fake(function (Request $request) use (&$analysisSubmissions) {
            if (
                $request->method() === 'POST'
                && $request->url() === 'http://fast-api.test/feder/sync-analyses'
            ) {
                $analysisSubmissions++;
                if ($analysisSubmissions === 1) {
                    return Http::response([
                        'detail' => [
                            'message' => 'Target table hr_biodata is locked.',
                            'active_job_id' => 'unrelated-job',
                        ],
                    ], 409);
                }

                return Http::response([
                    'job_id' => 'requested-analysis-job',
                    'resume_id' => 'requested-resume',
                    'status' => 'QUEUED',
                ], 202);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-jobs/unrelated-job'
            ) {
                return Http::response([
                    'job_id' => 'unrelated-job',
                    'job_kind' => 'APPLY',
                    'service_name' => 'GetListDosen',
                    'resume_id' => 'other-resume',
                    'sync_period' => null,
                    'status' => 'SUCCEEDED',
                    'progress' => [],
                ]);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-jobs/requested-analysis-job'
            ) {
                return Http::response([
                    'job_id' => 'requested-analysis-job',
                    'job_kind' => 'ANALYZE',
                    'service_name' => 'GetDataLengkapMahasiswaProdi',
                    'resume_id' => 'requested-resume',
                    'sync_period' => ['tahun' => 2003],
                    'status' => 'SUCCEEDED',
                    'progress' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 123,
                        'failed' => 0,
                    ],
                ]);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-resumes/requested-resume'
            ) {
                return Http::response([
                    'resume_id' => 'requested-resume',
                    'status' => 'READY',
                    'analysis' => [
                        'candidate_insert' => 0,
                        'candidate_update' => 0,
                        'unchanged' => 123,
                        'failed' => 0,
                    ],
                ]);
            }

            return Http::response([], 500);
        });

        $this->artisan('feeder:sync', [
            'service' => 'GetDataLengkapMahasiswaProdi',
            '--tahun' => '2003',
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain(
                'analysis is locked; following active job_id=unrelated-job.'
            )
            ->expectsOutputToContain(
                'active analysis job completed; retrying the requested service.'
            )
            ->expectsOutputToContain(
                'analysis queued job_id=requested-analysis-job resume_id=requested-resume'
            )
            ->assertSuccessful();

        $this->assertSame(2, $analysisSubmissions);
    }

    public function test_command_executes_year_range_sequentially(): void
    {
        $analysisYears = [];
        Http::fake(function (Request $request) use (&$analysisYears) {
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $analysisYears[] = $request['tahun'];
                $index = count($analysisYears);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'QUEUED',
                ], 202);
            }
            if (str_contains($request->url(), '/sync-jobs/')) {
                $index = count($analysisYears);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'SUCCEEDED',
                    'progress' => [],
                ]);
            }

            $index = count($analysisYears);

            return Http::response([
                'resume_id' => "resume-{$index}",
                'status' => 'READY',
                'analysis' => [],
            ]);
        });

        $this->artisan('feeder:sync', [
            'service' => 'GetAktivitasKuliahMahasiswa',
            '--tahun-start' => '2023',
            '--tahun-end' => '2024',
            '--analyze-only' => true,
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain('year [1/2] tahun=2023/2024')
            ->expectsOutputToContain('year [2/2] tahun=2024/2025')
            ->assertSuccessful();

        $this->assertSame([2023, 2024], $analysisYears);
    }

    public function test_command_rejects_incomplete_year_range(): void
    {
        Http::fake();

        $this->artisan('feeder:sync', [
            'service' => 'GetAktivitasKuliahMahasiswa',
            '--tahun-start' => '2023',
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain(
                '--tahun-start and --tahun-end must be provided together.'
            )
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_command_rejects_invalid_year_before_calling_fastapi(): void
    {
        Http::fake();

        $this->artisan('feeder:sync', [
            'service' => 'GetAgama',
            '--tahun' => '0',
            '--skip-dependency-warning' => true,
        ])
            ->expectsOutputToContain('--tahun must be a positive integer.')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_direct_transaction_sync_applies_valid_rows_and_warns_about_parent(): void
    {
        $services = [];
        $executions = [];
        Http::fake(function (Request $request) use (&$services, &$executions) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 1,
                    'items' => [
                        $this->catalogService(
                            'GetListAnggotaAktivitasMahasiswa',
                            [
                                'GetListAktivitasMahasiswa',
                                'GetDataLengkapMahasiswaProdi',
                            ],
                        ),
                    ],
                ]);
            }
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $services[] = (string) $request['service_name'];
                $index = count($services);

                return Http::response([
                    'job_id' => "analysis-{$index}",
                    'resume_id' => "resume-{$index}",
                    'status' => 'QUEUED',
                ], 202);
            }
            if (str_contains($request->url(), '/errors?')) {
                return Http::response([
                    'items' => [
                        [
                            'error_type' => 'REFERENCE',
                            'message' => 'Reference not found.',
                        ],
                        [
                            'error_type' => 'REFERENCE',
                            'message' => 'Reference not found.',
                        ],
                        [
                            'error_type' => 'MAPPING',
                            'message' => 'Required field is empty.',
                        ],
                        [
                            'error_type' => 'MAPPING',
                            'message' => 'Required field is empty.',
                        ],
                        [
                            'error_type' => 'DUPLICATE_KEY',
                            'message' => 'Duplicate key.',
                        ],
                    ],
                    'page' => 1,
                    'per_page' => 200,
                    'total' => 5,
                ]);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-jobs/analysis-1'
            ) {
                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'PARTIAL_SUCCESS',
                    'progress' => [
                        'candidate_insert' => 3,
                        'candidate_update' => 0,
                        'unchanged' => 2,
                        'failed' => 5,
                    ],
                ]);
            }
            if (str_contains($request->url(), '/sync-resumes/')) {
                return Http::response([
                    'resume_id' => 'resume-1',
                    'status' => 'READY',
                    'analysis' => [
                        'candidate_insert' => 3,
                        'candidate_update' => 0,
                        'unchanged' => 2,
                        'failed' => 5,
                    ],
                ]);
            }
            if (
                $request->method() === 'POST'
                && $request->url() === 'http://fast-api.test/feder/sync-jobs'
            ) {
                $executions[] = (string) $request['resume_id'];

                return Http::response([
                    'job_id' => 'execution-1',
                    'status' => 'QUEUED',
                ], 202);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-jobs/execution-1'
            ) {
                return Http::response([
                    'job_id' => 'execution-1',
                    'status' => 'PARTIAL_SUCCESS',
                    'progress' => [
                        'inserted' => 3,
                        'updated' => 0,
                        'unchanged' => 2,
                        'failed' => 5,
                    ],
                ]);
            }

            return Http::response([], 500);
        });

        $this->artisan('feeder:sync', [
            'service' => 'GetListAnggotaAktivitasMahasiswa',
            '--tahun' => '2024',
        ])
            ->expectsOutputToContain(
                'Auto-run dependency is disabled. Ensure these parent services are already synchronized:'
            )
            ->expectsOutputToContain(
                'Parent/reference data is missing (2 failed row(s)). 3 additional failed row(s) have non-reference causes. Valid insert/update candidates will continue to APPLY; invalid rows remain recorded for audit.'
            )
            ->expectsOutputToContain(
                'execution status=PARTIAL_SUCCESS insert=3 update=0 unchanged=2 failed=5'
            )
            ->assertSuccessful();

        $this->assertSame([
            'GetListAnggotaAktivitasMahasiswa',
        ], $services);
        $this->assertSame(['resume-1'], $executions);
    }

    public function test_non_periodic_service_ignores_year_range_and_submits_once(): void
    {
        $analysisPayloads = [];
        Http::fake(function (Request $request) use (&$analysisPayloads) {
            if ($request->url() === 'http://fast-api.test/feder/sync-services') {
                return Http::response([
                    'total' => 1,
                    'items' => [[
                        'service_name' => 'GetRiwayatFungsionalDosen',
                        'type' => 'trx',
                        'requires_sync_period' => false,
                        'dependencies' => ['GetListDosen'],
                    ]],
                ]);
            }
            if ($request->url() === 'http://fast-api.test/feder/sync-analyses') {
                $analysisPayloads[] = $request->data();

                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'QUEUED',
                ], 202);
            }
            if (
                $request->method() === 'GET'
                && $request->url()
                    === 'http://fast-api.test/feder/sync-jobs/analysis-1'
            ) {
                return Http::response([
                    'job_id' => 'analysis-1',
                    'resume_id' => 'resume-1',
                    'status' => 'SUCCEEDED',
                    'progress' => [
                        'candidate_insert' => 1,
                        'candidate_update' => 0,
                        'unchanged' => 0,
                        'failed' => 0,
                    ],
                ]);
            }
            if (str_contains($request->url(), '/sync-resumes/')) {
                return Http::response([
                    'resume_id' => 'resume-1',
                    'status' => 'READY',
                    'analysis' => [
                        'candidate_insert' => 1,
                        'candidate_update' => 0,
                        'unchanged' => 0,
                        'failed' => 0,
                    ],
                ]);
            }

            return Http::response([], 500);
        });

        $this->artisan('feeder:sync', [
            'service' => 'GetRiwayatFungsionalDosen',
            '--tahun-start' => '2003',
            '--tahun-end' => '2025',
            '--analyze-only' => true,
        ])
            ->expectsOutputToContain(
                'period=not-required; academic-year parameters ignored for this service.'
            )
            ->expectsOutputToContain(
                'Auto-run dependency is disabled. Ensure these parent services are already synchronized: GetListDosen.'
            )
            ->assertSuccessful();

        $this->assertCount(1, $analysisPayloads);
        $this->assertArrayNotHasKey('tahun', $analysisPayloads[0]);
    }

    /**
     * @param list<string> $dependencies
     * @return array<string, mixed>
     */
    private function catalogService(string $name, array $dependencies): array
    {
        return [
            'service_name' => $name,
            'type' => 'trx',
            'requires_sync_period' => true,
            'dependencies' => $dependencies,
        ];
    }
}
