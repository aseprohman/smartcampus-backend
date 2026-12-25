<?php

declare(strict_types=1);

use App\Core\Application\Payment\CreatePaymentChargeRequest;
use App\Core\Domain\Contracts\Payment\PaymentChannelServiceResolverInterface;
use App\Core\Domain\Contracts\Payment\PaymentWebhookVerifierInterface;
use App\Modules\Keuangan\Infrastructure\Eloquent\Seting\MPaymentChannel;

/*
|--------------------------------------------------------------------------
| Core Payment Library Examples
|--------------------------------------------------------------------------
|
| File ini hanya berisi contoh penggunaan internal library payment.
| Tidak di-load oleh framework dan aman dijadikan referensi implementasi
| di module Keuangan atau flow pembayaran lain.
|
*/

// Contoh 1: resolve service dari konfigurasi payment channel lalu create charge.
$paymentChannel = MPaymentChannel::query()->with(['paymentVendor', 'metodePembayaran'])->findOrFail(10);

$paymentService = app(PaymentChannelServiceResolverInterface::class)->forChannel($paymentChannel);

$chargeResult = $paymentService->charge(new CreatePaymentChargeRequest(
    orderId: 'ORDER-20260705-0001',
    grossAmount: 1500000,
    paymentChannelId: (int) $paymentChannel->getKey(),
    customerDetails: [
        'first_name' => 'Budi',
        'email' => 'budi@example.test',
        'phone' => '081234567890',
    ],
    itemDetails: [
        [
            'id' => 'SPP-SEMESTER-1',
            'price' => 1500000,
            'quantity' => 1,
            'name' => 'SPP Semester 1',
        ],
    ],
    customFields: [
        'custom_field1' => 'mahasiswa:1001',
        'custom_field2' => 'tagihan:2026-ganjil',
    ],
    callbackUrl: 'https://kampus.example.test/payment/callback',
    finishRedirectUrl: 'https://kampus.example.test/payment/finish',
    metadata: [
        'module' => 'keuangan',
        'source' => 'examples.php',
    ],
    // Jika false, library menghitung dan menambahkan fee Midtrans secara otomatis.
    amountIncludesServiceFee: false,
    paymentInformation: 'Budi · NIM 20260001 · SPP Semester 1',
));

// Contoh hasil yang biasanya dipakai caller:
// $chargeResult->virtualAccount
// $chargeResult->qrCodeUrl
// $chargeResult->normalizedStatus

// Contoh 2: cek status pembayaran berdasarkan order id.
$statusResult = $paymentService->status('ORDER-20260705-0001', $paymentChannel->id);

// Contoh 3: verifikasi webhook Midtrans berdasarkan vendor_code.
$webhookPayload = [
    'order_id' => 'ORDER-20260705-0001',
    'status_code' => '200',
    'gross_amount' => '1500000.00',
    'transaction_status' => 'settlement',
    'signature_key' => 'midtrans-signature-from-http-body',
];

$verifiedWebhook = app(PaymentWebhookVerifierInterface::class)->verify($webhookPayload, 'BCA');
