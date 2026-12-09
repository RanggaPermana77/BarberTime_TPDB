<?php

return [
    'subscription_price' => 99000,

    'payment_driver' => env('PAYMENT_DRIVER', 'midtrans'),

    'midtrans_server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'midtrans_client_key' => env('MIDTRANS_CLIENT_KEY', ''),

    // Integrasi tahap ini khusus Midtrans Sandbox.
    'midtrans_snap_url' =>
        'https://app.sandbox.midtrans.com/snap/v1/transactions',

    'midtrans_api_url' =>
        'https://api.sandbox.midtrans.com/v2',

    'payment_policy' => 'full',
    'payment_percentage' => 100,
    'hold_minutes' => 15,

    'seed_admin_password' => env('BARBERTIME_SEED_ADMIN_PASSWORD'),
];