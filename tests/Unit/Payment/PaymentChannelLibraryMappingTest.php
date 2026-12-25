<?php

namespace Tests\Unit\Payment;

use App\Modules\Keuangan\Application\Services\Seting\MPaymentChannelMutationService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use PHPUnit\Framework\TestCase;

final class PaymentChannelLibraryMappingTest extends TestCase
{
    public function test_it_links_and_unlinks_a_library_without_removing_other_info(): void
    {
        $service = new MPaymentChannelMutationService;
        $channel = new MPaymentChannel;
        $channel->info = [
            'gateway' => 'legacy',
            'service_key' => 'legacy_service',
            'midtrans' => ['bank' => 'bni'],
            'instructions' => ['locale' => 'id'],
        ];

        $service->fill($channel, ['payment_library_key' => 'virtual_account']);

        self::assertSame('midtrans', $channel->info['gateway']);
        self::assertSame('virtual_account', $channel->info['service_key']);
        self::assertSame('bni', $channel->info['midtrans']['bank']);
        self::assertSame('id', $channel->info['instructions']['locale']);

        $service->fill($channel, ['payment_library_key' => null]);

        self::assertArrayNotHasKey('gateway', $channel->info);
        self::assertArrayNotHasKey('service_key', $channel->info);
        self::assertSame('bni', $channel->info['midtrans']['bank']);
        self::assertSame('id', $channel->info['instructions']['locale']);
    }
}
