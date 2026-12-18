<?php
declare(strict_types=1);

return [
    'dsn' => getenv('SIM_DB_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=sim_umkm;charset=utf8mb4',
    'db_user' => getenv('SIM_DB_USER') ?: 'root',
    'db_password' => getenv('SIM_DB_PASSWORD') ?: '',
    'app_debug' => filter_var(getenv('SIM_APP_DEBUG') ?: '0', FILTER_VALIDATE_BOOLEAN),
    'delivery_fee_per_km' => 3000,
    'minimum_delivery_fee' => 5000,
    'payment_instructions' => [
        'qris' => [
            'title' => 'QRIS',
            'note' => 'Minta kode QRIS langsung kepada toko sebelum membayar.',
        ],
        'ewallet' => [
            'title' => 'DANA',
            'account' => '0895405715745',
            'owner' => 'NAIFAH AINI ZAHRA',
        ],
        'manual_transfer' => [
            'title' => 'Transfer bank',
            'accounts' => [
                ['bank' => 'SeaBank', 'account' => '901016982272', 'owner' => 'NAIFAH AINI ZAHRA'],
                ['bank' => 'BRI', 'account' => '57950105 - 5481 -530', 'owner' => 'NAIFAH AINI ZAHRA'],
                ['bank' => 'BNI', 'account' => '1891391669', 'owner' => 'NAIFAH AINI ZAHRA'],
            ],
        ],
    ],
];
