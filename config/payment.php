<?php

return [
    'midtrans' => [
        'vendors' => [
            'BCA' => [
                'server_key' => env('PAYMENT_MIDTRANS_BCA_SERVER_KEY'),
                'client_key' => env('PAYMENT_MIDTRANS_BCA_CLIENT_KEY'),
                'merchant_id' => env('PAYMENT_MIDTRANS_BCA_MERCHANT_ID'),
                'is_production' => filter_var(env('PAYMENT_MIDTRANS_BCA_IS_PRODUCTION', false), FILTER_VALIDATE_BOOL),
                'is_3ds' => filter_var(env('PAYMENT_MIDTRANS_BCA_IS_3DS', false), FILTER_VALIDATE_BOOL),
            ],
        ],
    ],
];
