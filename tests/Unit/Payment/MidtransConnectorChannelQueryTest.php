<?php

namespace Tests\Unit\Payment;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\Payment\MidtransPaymentAvailabilityInterface;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MMetodePembayaran;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentVendor;
use App\Modules\System\Application\Actions\RunMidtransDemoTransactionAction;
use App\Modules\System\Application\DTO\RunMidtransDemoTransactionData;
use App\Modules\System\Application\Queries\GetMidtransConfigurationQuery;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CorePaymentDatabase;
use Tests\TestCase;

final class MidtransConnectorChannelQueryTest extends TestCase
{
    use CorePaymentDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpCorePaymentDatabase();
        $this->app->bind(
            MidtransPaymentAvailabilityInterface::class,
            static fn (): MidtransPaymentAvailabilityInterface => new class implements MidtransPaymentAvailabilityInterface
            {
                public function enabledPaymentCodes(): ?array
                {
                    return null;
                }
            },
        );
        Schema::create('system_config_params', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedSmallInteger('id_config_categories');
            $table->string('config_key');
            $table->text('config_value')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }

    protected function tearDown(): void
    {
        $this->tearDownCorePaymentDatabase();
        parent::tearDown();
    }

    public function test_it_includes_active_unlinked_channels_and_excludes_inactive_channels(): void
    {
        $bni = MPaymentVendor::query()->create([
            'vendor' => 'Bank Negara Indonesia',
            'vendor_code' => 'BNI',
            'is_active' => true,
        ]);
        $bca = MPaymentVendor::query()->create([
            'vendor' => 'Bank Central Asia',
            'vendor_code' => 'BCA',
            'is_active' => true,
        ]);
        $method = MMetodePembayaran::query()->create([
            'metode_bayar' => 'Virtual Account',
            'is_active' => true,
            'is_auto_confirm' => true,
        ]);
        MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $bni->id,
            'display_name' => 'BNI VA',
            'is_active' => true,
        ]);
        MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $bca->id,
            'display_name' => 'BCA VA',
            'info' => ['gateway' => 'midtrans', 'service_key' => 'virtual_account'],
            'is_active' => false,
        ]);

        $result = $this->app->make(GetMidtransConfigurationQuery::class)->execute();
        $vendors = collect($result['payment_vendors'])->keyBy('vendor_code');

        self::assertSame('unlinked', $vendors->get('BNI')['channels'][0]['link_status']);
        self::assertFalse($vendors->get('BNI')['channels'][0]['is_executable']);
        self::assertSame([], $vendors->get('BCA')['channels']);
    }

    public function test_demo_rejects_an_unlinked_channel_before_calling_midtrans(): void
    {
        config()->set('audit.defer_until_commit', false);
        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'Bank Negara Indonesia',
            'vendor_code' => 'BNI',
            'is_active' => true,
        ]);
        $method = MMetodePembayaran::query()->create([
            'metode_bayar' => 'Virtual Account',
            'is_active' => true,
            'is_auto_confirm' => true,
        ]);
        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'display_name' => 'BNI VA',
            'is_active' => true,
        ]);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('Unsupported payment gateway configured');

        $this->app->make(RunMidtransDemoTransactionAction::class)->execute(
            new RunMidtransDemoTransactionData(10000, $vendor->id, $channel->id),
            null,
        );
    }

    public function test_it_disables_snap_channels_that_are_inactive_for_the_midtrans_merchant(): void
    {
        $this->app->bind(
            MidtransPaymentAvailabilityInterface::class,
            static fn (): MidtransPaymentAvailabilityInterface => new class implements MidtransPaymentAvailabilityInterface
            {
                public function enabledPaymentCodes(): ?array
                {
                    return ['bca_va'];
                }
            },
        );
        $vendor = MPaymentVendor::query()->create([
            'vendor' => 'Bank Danamon',
            'vendor_code' => 'DANAMON',
            'is_active' => true,
        ]);
        $method = MMetodePembayaran::query()->create([
            'metode_bayar' => 'Virtual Account',
            'is_active' => true,
            'is_auto_confirm' => true,
        ]);
        $channel = MPaymentChannel::query()->create([
            'id_metode_pembayaran' => $method->id,
            'id_payment_vendor' => $vendor->id,
            'display_name' => 'VA Danamon',
            'info' => [
                'gateway' => 'midtrans',
                'service_key' => 'snap_virtual_account',
                'midtrans' => ['enabled_payment' => 'danamon_va'],
            ],
            'is_active' => true,
        ]);

        $result = $this->app->make(GetMidtransConfigurationQuery::class)->execute();
        $option = $result['payment_vendors'][0]['channels'][0];

        self::assertSame('inactive', $option['provider_availability']);
        self::assertSame('provider_inactive', $option['link_status']);
        self::assertFalse($option['is_executable']);

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('not active for this Midtrans merchant');

        $this->app->make(RunMidtransDemoTransactionAction::class)->execute(
            new RunMidtransDemoTransactionData(10000, $vendor->id, $channel->id),
            null,
        );
    }
}
