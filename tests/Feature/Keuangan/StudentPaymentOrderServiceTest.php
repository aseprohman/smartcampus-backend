<?php

namespace Tests\Feature\Keuangan;

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Application\Payment\PaymentChargeResult;
use App\Core\Application\Payment\PaymentStatusResult;
use App\Core\Application\Payment\VerifiedPaymentWebhook;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceInterface;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentWebhookVerifierInterface;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Infrastructure\Payment\Midtrans\MidtransServiceFeeCalculator;
use App\Modules\Keuangan\Application\DTO\Tagihan\StudentPaymentOrderData;
use App\Modules\Keuangan\Application\Services\Tagihan\PembayaranBiayaAllocationService;
use App\Modules\Keuangan\Application\Services\Tagihan\StudentPaymentOrderService;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class StudentPaymentOrderServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_pending_order_reserves_bill_and_paid_webhook_books_it_once(): void
    {
        $fixture = DB::table('mahasiswa_biaya_kuliah as bill')
            ->whereNull('bill.deleted_at')
            ->whereRaw('COALESCE(bill.sisa, bill.tagihan - COALESCE(bill.beasiswa, 0) - COALESCE(bill.pembayaran, 0)) >= 1000')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('payment_order')->whereColumn('payment_order.id_mahasiswa_account', 'bill.id_mahasiswa_account')->whereIn('payment_order.status', ['initiating', 'pending', 'authorized', 'challenge']))
            ->first(['bill.id', 'bill.id_mahasiswa_account', 'bill.id_komponen_biaya', 'bill.pembayaran']);
        if ($fixture === null) {
            self::markTestSkipped('Fixture piutang mahasiswa tidak tersedia.');
        }
        $channel = MPaymentChannel::query()
            ->where('is_active', true)
            ->whereHas('paymentVendor', fn ($query) => $query->where('is_active', true))
            ->whereHas('metodePembayaran', fn ($query) => $query->where('is_active', true)->where('is_auto_confirm', true))
            ->whereIn(DB::raw("info->>'service_key'"), ['virtual_account', 'mandiri_bill', 'snap_virtual_account', 'qris', 'gopay', 'over_the_counter'])
            ->first();
        if (! $channel instanceof MPaymentChannel) {
            self::markTestSkipped('Payment channel gateway aktif tidak tersedia.');
        }

        $gateway = new class implements PaymentChannelServiceInterface
        {
            public function charge(CreatePaymentChargeRequest $request): PaymentChargeResult
            {
                return new PaymentChargeResult(
                    orderId: $request->orderId,
                    transactionId: 'gateway-test-transaction',
                    externalStatus: 'pending',
                    normalizedStatus: 'pending',
                    paymentType: 'bank_transfer',
                    expiresAt: now()->addHour()->toIso8601String(),
                    virtualAccount: ['bank' => 'bca', 'va_number' => '1234567890'],
                    paymentCode: null,
                    qrCodeUrl: null,
                    deeplinkUrl: null,
                    statusUrl: null,
                    cancelUrl: null,
                );
            }

            public function status(string $orderId, int $paymentChannelId): PaymentStatusResult
            {
                return new PaymentStatusResult($orderId, 'gateway-test-transaction', 'pending', 'pending', 'bank_transfer');
            }
        };
        $resolver = $this->createMock(PaymentChannelServiceResolverInterface::class);
        $resolver->method('describeChannel')->willReturn(['is_executable' => true, 'is_linked' => true, 'link_status' => 'linked', 'payment_library_key' => 'virtual_account']);
        $resolver->method('forChannel')->willReturn($gateway);
        $webhooks = $this->createMock(PaymentWebhookVerifierInterface::class);
        $webhooks->method('verify')->willReturnCallback(static fn (array $payload): VerifiedPaymentWebhook => new VerifiedPaymentWebhook(
            true,
            (string) $payload['order_id'],
            'gateway-test-transaction',
            'bank_transfer',
            (string) $payload['transaction_status'],
            $payload['transaction_status'] === 'refund' ? 'refunded' : 'paid',
            null,
            $payload,
        ));
        $service = new StudentPaymentOrderService(
            app(TransactionManagerInterface::class),
            $resolver,
            $webhooks,
            app(MidtransServiceFeeCalculator::class),
            app(PembayaranBiayaAllocationService::class),
            null,
        );
        $beforePayments = (int) $fixture->pembayaran;
        $result = $service->create((int) $fixture->id_mahasiswa_account, new StudentPaymentOrderData(
            (int) $channel->id,
            [['id_komponen_biaya' => (int) $fixture->id_komponen_biaya, 'jumlah_bayar' => 1000]],
        ));

        self::assertSame('pending', $result['status']);
        self::assertDatabaseHas('payment_order_item', ['id_mahasiswa_biaya_kuliah' => $fixture->id, 'amount' => 1000]);
        self::assertSame($beforePayments, (int) DB::table('mahasiswa_biaya_kuliah')->where('id', $fixture->id)->value('pembayaran'));
        self::assertSame(0, DB::table('mahasiswa_biaya_pembayaran')->where('transaction_id', $result['transaction_id'])->count());

        $resumed = $service->create((int) $fixture->id_mahasiswa_account, new StudentPaymentOrderData(
            (int) $channel->id,
            [['id_komponen_biaya' => (int) $fixture->id_komponen_biaya, 'jumlah_bayar' => 1000]],
        ));
        self::assertSame($result['transaction_id'], $resumed['transaction_id']);
        self::assertSame(1, DB::table('payment_order')->where('id_mahasiswa_account', $fixture->id_mahasiswa_account)->count());

        $payload = [
            'order_id' => $result['transaction_id'],
            'transaction_id' => 'gateway-test-transaction',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'status_code' => '200',
            'gross_amount' => (string) $result['charged_amount'],
            'signature_key' => str_repeat('a', 128),
        ];
        $service->webhook($payload);
        $service->webhook($payload);

        self::assertSame($beforePayments + 1000, (int) DB::table('mahasiswa_biaya_kuliah')->where('id', $fixture->id)->value('pembayaran'));
        self::assertSame(1, DB::table('mahasiswa_biaya_pembayaran')->where('transaction_id', $result['transaction_id'])->count());
        self::assertDatabaseHas('payment_order', ['transaction_id' => $result['transaction_id'], 'status' => 'paid']);

        $refundPayload = [...$payload, 'transaction_status' => 'refund'];
        $service->webhook($refundPayload);
        $service->webhook($refundPayload);

        self::assertSame($beforePayments, (int) DB::table('mahasiswa_biaya_kuliah')->where('id', $fixture->id)->value('pembayaran'));
        self::assertSame(0, DB::table('mahasiswa_biaya_pembayaran')->where('transaction_id', $result['transaction_id'])->whereNull('deleted_at')->count());
        self::assertDatabaseHas('payment_order', ['transaction_id' => $result['transaction_id'], 'status' => 'refunded']);
    }
}
