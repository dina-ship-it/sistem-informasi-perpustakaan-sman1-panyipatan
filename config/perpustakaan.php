<?php

return [
    // Tarif denda per hari keterlambatan (Rp). Ubah lewat .env.
    'tarif_denda_per_hari' => (int) env('DENDA_TARIF_PER_HARI', 500),

    'midtrans' => [
        'server_key'    => env('MIDTRANS_SERVER_KEY'),
        'client_key'    => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    ],
];