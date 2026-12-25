<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Login (FR-02)
    |--------------------------------------------------------------------------
    | Tombol login satu klik untuk portofolio. Aktif otomatis di luar production,
    | atau paksa lewat DEMO_LOGIN_ENABLED di .env.
    */
    'demo_login' => [
        'enabled' => env('DEMO_LOGIN_ENABLED', env('APP_ENV', 'production') !== 'production'),
        'accounts' => [
            'admin' => 'admin@helpdesk.test',
            'it_support' => 'support@helpdesk.test',
            'user' => 'user@helpdesk.test',
        ],
    ],

    // Batas ukuran lampiran (KB) dan tipe file yang diizinkan (FR-03).
    'attachment' => [
        'max_kb' => 2048,
        'mimes' => ['jpg', 'jpeg', 'png'],
    ],

];
