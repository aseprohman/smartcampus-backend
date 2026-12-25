<?php

namespace Tests\Modules\Feeder\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ListFeederSyncServicesCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('feeder.fastapi.base_url', 'http://fast-api.test');
        config()->set('feeder.fastapi.hmac_enabled', false);
    }

    public function test_command_lists_services_in_dependency_order(): void
    {
        Http::fake([
            'http://fast-api.test/feder/sync-services' => Http::response([
                'total' => 2,
                'items' => [
                    $this->service(2, 'GetAktivitasKuliahMahasiswa', 'trx', 'mahasiswa_rekap_studi', true),
                    $this->service(1, 'GetAgama', 'ref', 'm_ref_data'),
                ],
            ]),
        ]);

        $this->artisan('feeder:services')
            ->expectsTable(
                ['Order', 'Type', 'Service', 'Target', 'Periode'],
                [
                    [1, 'ref', 'GetAgama', 'm_ref_data', '-'],
                    [2, 'trx', 'GetAktivitasKuliahMahasiswa', 'mahasiswa_rekap_studi', 'required'],
                ],
            )
            ->expectsOutputToContain('Total service: 2')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'http://fast-api.test/feder/sync-services'
            && $request->hasHeader('X-Request-Id'));
    }

    public function test_command_filters_transaction_services(): void
    {
        Http::fake([
            'http://fast-api.test/feder/sync-services' => Http::response([
                'total' => 2,
                'items' => [
                    $this->service(1, 'GetAgama', 'ref', 'm_ref_data'),
                    $this->service(2, 'GetListKelasKuliah', 'trx', 'jadwal_kelas', true),
                ],
            ]),
        ]);

        $this->artisan('feeder:services', ['--type' => 'trx'])
            ->expectsTable(
                ['Order', 'Type', 'Service', 'Target', 'Periode'],
                [[2, 'trx', 'GetListKelasKuliah', 'jadwal_kelas', 'required']],
            )
            ->expectsOutputToContain('Total service type=trx: 1')
            ->doesntExpectOutputToContain('GetAgama')
            ->assertSuccessful();
    }

    public function test_command_accepts_master_as_reference_service_alias(): void
    {
        Http::fake([
            'http://fast-api.test/feder/sync-services' => Http::response([
                'total' => 2,
                'items' => [
                    $this->service(1, 'GetAgama', 'ref', 'm_ref_data'),
                    $this->service(2, 'GetListKelasKuliah', 'trx', 'jadwal_kelas', true),
                ],
            ]),
        ]);

        $this->artisan('feeder:services', ['--type' => 'master'])
            ->expectsTable(
                ['Order', 'Type', 'Service', 'Target', 'Periode'],
                [[1, 'ref', 'GetAgama', 'm_ref_data', '-']],
            )
            ->expectsOutputToContain('Total service type=ref: 1')
            ->doesntExpectOutputToContain('GetListKelasKuliah')
            ->assertSuccessful();
    }

    public function test_command_rejects_invalid_type_without_calling_fastapi(): void
    {
        Http::fake();

        $this->artisan('feeder:services', ['--type' => 'invalid'])
            ->expectsOutputToContain('--type must be master, ref, or trx.')
            ->assertFailed();

        Http::assertNothingSent();
    }

    /**
     * @return array<string, mixed>
     */
    private function service(
        int $order,
        string $serviceName,
        string $type,
        string $table,
        bool $requiresPeriod = false,
    ): array {
        return [
            'order' => $order,
            'service_name' => $serviceName,
            'type' => $type,
            'sync_scope' => $type === 'ref' ? 'MASTER' : 'TRANSACTION',
            'mapping_version' => 'test-v1',
            'requires_sync_period' => $requiresPeriod,
            'requires_single_period' => false,
            'dependency_order' => $order,
            'dependencies' => [],
            'targets' => [['table' => $table, 'upsert_keys' => ['id_feeder']]],
        ];
    }
}
