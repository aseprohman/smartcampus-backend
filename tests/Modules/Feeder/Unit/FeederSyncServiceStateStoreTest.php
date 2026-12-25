<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Application\Services\FeederSyncServiceStateStore;
use Illuminate\Support\Carbon;
use Tests\TestCase;

final class FeederSyncServiceStateStoreTest extends TestCase
{
    public function test_it_persists_and_decorates_aggregated_service_state_for_24_hours(): void
    {
        Carbon::setTestNow('2026-07-28T10:00:00+07:00');
        config()->set('feeder.ui.service_state_cache_store', 'array');
        config()->set('feeder.ui.service_state_ttl_hours', 24);
        $store = app(FeederSyncServiceStateStore::class);

        $state = $store->putFromRun([
            'id' => 'run-1',
            'type' => 'trx',
            'current_item_id' => 'item-2',
            'items' => [
                [
                    'id' => 'item-1',
                    'service_name' => 'GetKRSMahasiswa',
                    'type' => 'trx',
                    'status' => 'SUCCEEDED',
                    'phase' => 'APPLYING',
                    'progress_percent' => 100,
                    'progress' => ['inserted' => 10, 'unchanged' => 5],
                ],
                [
                    'id' => 'item-2',
                    'service_name' => 'GetKRSMahasiswa',
                    'type' => 'trx',
                    'status' => 'ANALYZING',
                    'phase' => 'ANALYZING',
                    'progress_percent' => 50,
                    'progress' => ['candidate_insert' => 3, 'unchanged' => 2],
                ],
            ],
        ], 'GetKRSMahasiswa');

        self::assertSame('run-1', $state['run_id']);
        self::assertSame('ANALYZING', $state['status']);
        self::assertSame(10, $state['progress']['inserted']);
        self::assertSame(7, $state['progress']['unchanged']);
        self::assertSame(
            now()->addHours(24)->getTimestamp(),
            Carbon::parse($state['expires_at'])->getTimestamp(),
        );

        $catalog = $store->decorateCatalog([
            'items' => [[
                'service_name' => 'GetKRSMahasiswa',
                'type' => 'trx',
            ]],
            'total' => 1,
        ]);

        self::assertSame($state['group_state_id'], $catalog['items'][0]['group_state_id']);
        self::assertSame($state, $catalog['items'][0]['group_state']);
        Carbon::setTestNow();
    }
}
