<?php

return [
    'subscription_price' => 99000,

    'payment_driver' => env('PAYMENT_DRIVER', 'midtrans'),
    'midtrans_server_key' => env('MIDTRANS_SERVER_KEY'),
    'midtrans_client_key' => env('MIDTRANS_CLIENT_KEY'),

    'payment_policy' => 'full',
    'payment_percentage' => 100,
    'hold_minutes' => 15,

    'seed_admin_password' => env('BARBERTIME_SEED_ADMIN_PASSWORD'),
];