<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment
    |--------------------------------------------------------------------------
    |
    | Berapa lama customer punya waktu untuk menyelesaikan pembayaran sebelum
    | order otomatis kedaluwarsa (dibatalkan oleh scheduler). Brief §0 no. 5
    | dan §4 no. 1: default 15 menit, dibuat configurable di sini.
    |
    */
    'payment' => [
        'deadline_minutes' => env('JASTIP_PAYMENT_DEADLINE_MINUTES', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pencarian Jastiper & Expiration
    |--------------------------------------------------------------------------
    |
    | Batas waktu pencarian jastiper sebelum pesanan yang belum deal otomatis
    | kedaluwarsa / dibatalkan oleh sistem. Default 60 menit (1 jam).
    |
    */
    'order_search' => [
        'timeout_minutes' => env('JASTIP_SEARCH_TIMEOUT_MINUTES', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Persiapan Belanja Jastiper (Order Diproses)
    |--------------------------------------------------------------------------
    |
    | Batas waktu sejak order dibayar dan masuk status 'diproses' sebelum
    | otomatis dibatalkan sistem jika jastiper tidak kunjung update status
    | ambil barang (default 60 menit / 1 jam).
    |
    */
    'order_processing' => [
        'timeout_minutes' => env('JASTIP_PROCESSING_TIMEOUT_MINUTES', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Komisi
    |--------------------------------------------------------------------------
    |
    | Persentase komisi platform yang dipotong dari agreed_fare saat order
    | selesai/diterima, sebelum sisanya dikreditkan ke wallet jastiper.
    | Brief §2.5: hardcode dulu tapi gampang diubah lewat config/env.
    |
    */
    'komisi' => [
        'percentage' => env('JASTIP_KOMISI_PERCENTAGE', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Badge / Trust Level
    |--------------------------------------------------------------------------
    |
    | Threshold untuk level badge Jastiper.
    |
    */
    'badge' => [
        'thresholds' => [
            'silver' => [
                'total_completed_orders' => 10,
                'avg_rating' => 4.0,
            ],
            'gold' => [
                'total_completed_orders' => 30,
                'avg_rating' => 4.5,
                'avg_response_time_minutes' => 5,
            ],
            'platinum' => [
                'total_completed_orders' => 75,
                'avg_rating' => 4.8,
                'avg_response_time_minutes' => 3,
            ],
        ],
    ],

];