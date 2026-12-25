<?php

namespace Tests\Unit\Payment;

use App\Core\Infrastructure\Payment\Midtrans\EnvMidtransVendorCredentialResolver;
use App\Modules\System\Application\DTO\UpdateMidtransConfigurationData;
use App\Modules\System\Application\Services\MidtransConfigurationService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SystemConfigMidtransVendorCredentialResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement(<<<'SQL'
            CREATE TEMPORARY TABLE system_config_params (
                id serial PRIMARY KEY,
                id_config_categories smallint NOT NULL,
                config_key varchar(100) NOT NULL,
                config_desc varchar(100),
                config_value text,
                is_masking boolean DEFAULT false,
                is_active boolean DEFAULT true,
                created_at timestamp,
                updated_at timestamp
            ) ON COMMIT PRESERVE ROWS
            SQL);
    }

    protected function tearDown(): void
    {
        DB::statement('DROP TABLE IF EXISTS pg_temp.system_config_params');
        parent::tearDown();
    }

    public function test_it_prefers_encrypted_category_two_records_over_environment_configuration(): void
    {
        config()->set('payment.midtrans.vendors.BCA.server_key', 'environment-server-key');
        config()->set('payment.midtrans.vendors.BCA.is_production', true);
        config()->set('payment.midtrans.vendors.BCA.is_3ds', true);

        DB::table('system_config_params')->insert([
            [
                'id_config_categories' => 2,
                'config_key' => 'midtrans_server_key',
                'config_value' => Crypt::encryptString('database-server-key'),
                'is_masking' => true,
                'is_active' => true,
            ],
            [
                'id_config_categories' => 2,
                'config_key' => 'midtrans_client_key',
                'config_value' => Crypt::encryptString('database-client-key'),
                'is_masking' => true,
                'is_active' => true,
            ],
            [
                'id_config_categories' => 2,
                'config_key' => 'midtrans_merchant_id',
                'config_value' => 'merchant-bca',
                'is_masking' => false,
                'is_active' => true,
            ],
        ]);

        $credentials = (new EnvMidtransVendorCredentialResolver)->resolveForVendor('bca');

        self::assertSame('database-server-key', $credentials->serverKey);
        self::assertSame('database-client-key', $credentials->clientKey);
        self::assertSame('merchant-bca', $credentials->merchantId);
        self::assertTrue($credentials->isProduction);
        self::assertTrue($credentials->is3ds);
    }

    public function test_it_encrypts_only_server_and_client_keys_when_saving_configuration(): void
    {
        config()->set('audit.defer_until_commit', false);

        $service = $this->app->make(MidtransConfigurationService::class);
        $service->update(new UpdateMidtransConfigurationData(
            serverKey: 'server-secret',
            clientKey: 'client-secret',
            merchantId: 'merchant-plain',
        ), null);

        $rows = DB::table('system_config_params')
            ->where('id_config_categories', 2)
            ->get()
            ->keyBy('config_key');

        self::assertTrue((bool) $rows->get('midtrans_server_key')->is_masking);
        self::assertSame('server-secret', Crypt::decryptString($rows->get('midtrans_server_key')->config_value));
        self::assertTrue((bool) $rows->get('midtrans_client_key')->is_masking);
        self::assertSame('client-secret', Crypt::decryptString($rows->get('midtrans_client_key')->config_value));

        self::assertFalse((bool) $rows->get('midtrans_merchant_id')->is_masking);
        self::assertSame('merchant-plain', $rows->get('midtrans_merchant_id')->config_value);
        self::assertSame([
            'midtrans_client_key',
            'midtrans_merchant_id',
            'midtrans_server_key',
        ], $rows->keys()->sort()->values()->all());
    }
}
