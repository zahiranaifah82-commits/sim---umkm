<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$samples = [
    [
        'name' => 'Pempek Siger Demo',
        'slug' => 'pempek-siger-demo',
        'owner' => 'Pemilik Demo Pempek',
        'phone' => '080000000001',
        'email' => 'pempek@umkm-demo.test',
        'district' => 'Way Halim',
        'subdistrict' => 'Way Halim Permai',
        'address' => 'ALAMAT CONTOH - ganti dengan alamat usaha sebenarnya',
        'latitude' => -5.3869,
        'longitude' => 105.2763,
        'category' => 'Pempek & Makanan',
        'products' => [
            ['Pempek Kapal Selam Demo', 'Contoh produk. Sesuaikan deskripsi, harga, dan stok dengan toko.', 18000, 25],
            ['Pempek Lenjer Demo', 'Contoh produk. Sesuaikan deskripsi, harga, dan stok dengan toko.', 12000, 30],
        ],
        'addon' => ['Extra Cuko Demo', 2000],
    ],
    [
        'name' => 'Kedai Kopi Kedaton Demo',
        'slug' => 'kedai-kopi-kedaton-demo',
        'owner' => 'Pemilik Demo Kopi',
        'phone' => '080000000002',
        'email' => 'kopi@umkm-demo.test',
        'district' => 'Kedaton',
        'subdistrict' => 'Kedaton',
        'address' => 'ALAMAT CONTOH - ganti dengan alamat usaha sebenarnya',
        'latitude' => -5.3970,
        'longitude' => 105.2550,
        'category' => 'Kopi & Minuman',
        'products' => [
            ['Kopi Susu Demo', 'Contoh produk. Sesuaikan deskripsi, harga, dan stok dengan toko.', 15000, 30],
            ['Es Kopi Demo', 'Contoh produk. Sesuaikan deskripsi, harga, dan stok dengan toko.', 18000, 25],
        ],
        'addon' => ['Extra Shot Demo', 5000],
    ],
    [
        'name' => 'Warung Pindang Teluk Betung Demo',
        'slug' => 'warung-pindang-teluk-betung-demo',
        'owner' => 'Pemilik Demo Pindang',
        'phone' => '080000000003',
        'email' => 'pindang@umkm-demo.test',
        'district' => 'Teluk Betung Selatan',
        'subdistrict' => 'Teluk Betung',
        'address' => 'ALAMAT CONTOH - ganti dengan alamat usaha sebenarnya',
        'latitude' => -5.4450,
        'longitude' => 105.2650,
        'category' => 'Masakan Lampung',
        'products' => [
            ['Pindang Patin Demo', 'Contoh produk. Sesuaikan deskripsi, harga, dan stok dengan toko.', 28000, 20],
            ['Nasi Pindang Demo', 'Contoh produk. Sesuaikan deskripsi, harga, dan stok dengan toko.', 32000, 20],
        ],
        'addon' => null,
    ],
];

$pdo = db();
$locationLookup = $pdo->prepare(
    'SELECT id FROM districts WHERE district_name = ? AND subdistrict_name = ?'
);
$slugLookup = $pdo->prepare('SELECT id FROM tenants WHERE slug = ?');
$emailLookup = $pdo->prepare(
    'SELECT id FROM tenants WHERE email = ?
     UNION ALL SELECT id FROM users WHERE email = ? LIMIT 1'
);

foreach ($samples as $sample) {
    $slugLookup->execute([$sample['slug']]);
    $emailLookup->execute([$sample['email'], $sample['email']]);
    if ($slugLookup->fetch() || $emailLookup->fetch()) {
        fwrite(STDERR, "Akun contoh belum dibuat: data dengan slug/email {$sample['slug']} sudah ada.\n");
        fwrite(STDERR, "Tidak ada data yang diubah. Jika pernah menjalankan skrip ini, gunakan akun yang sudah dibuat.\n");
        exit(1);
    }

    $locationLookup->execute([$sample['district'], $sample['subdistrict']]);
    if (!$locationLookup->fetch()) {
        fwrite(STDERR, "Wilayah contoh {$sample['district']} - {$sample['subdistrict']} tidak ditemukan. Impor schema.sql terlebih dahulu.\n");
        exit(1);
    }
}

$credentials = [];
$pdo->beginTransaction();

try {
    $tenantInsert = $pdo->prepare(
        'INSERT INTO tenants (name, slug, owner_name, phone, email, subscription_status)
         VALUES (?, ?, ?, ?, ?, "trial")'
    );
    $userInsert = $pdo->prepare(
        'INSERT INTO users (tenant_id, name, email, password, role)
         VALUES (?, ?, ?, ?, "tenant_admin")'
    );
    $locationInsert = $pdo->prepare(
        'INSERT INTO merchant_locations
         (tenant_id, district_id, address_detail, latitude, longitude)
         VALUES (?, ?, ?, ?, ?)'
    );
    $categoryInsert = $pdo->prepare(
        'INSERT INTO categories (tenant_id, name) VALUES (?, ?)'
    );
    $productInsert = $pdo->prepare(
        'INSERT INTO products
         (tenant_id, category_id, name, description, price, is_available)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    $inventoryInsert = $pdo->prepare(
        'INSERT INTO inventories (tenant_id, product_id, stock_quantity) VALUES (?, ?, ?)'
    );
    $addonInsert = $pdo->prepare(
        'INSERT INTO product_addons (tenant_id, product_id, name, additional_price)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($samples as $sample) {
        $locationLookup->execute([$sample['district'], $sample['subdistrict']]);
        $districtId = (int) $locationLookup->fetchColumn();

        $tenantInsert->execute([
            $sample['name'],
            $sample['slug'],
            $sample['owner'],
            $sample['phone'],
            $sample['email'],
        ]);
        $tenantId = (int) $pdo->lastInsertId();

        $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $userInsert->execute([
            $tenantId,
            $sample['owner'],
            $sample['email'],
            password_hash($password, PASSWORD_DEFAULT),
        ]);

        $locationInsert->execute([
            $tenantId,
            $districtId,
            $sample['address'],
            $sample['latitude'],
            $sample['longitude'],
        ]);

        $categoryInsert->execute([$tenantId, $sample['category']]);
        $categoryId = (int) $pdo->lastInsertId();

        foreach ($sample['products'] as $index => $product) {
            $productInsert->execute([
                $tenantId,
                $categoryId,
                $product[0],
                $product[1],
                $product[2],
            ]);
            $productId = (int) $pdo->lastInsertId();
            $inventoryInsert->execute([$tenantId, $productId, $product[3]]);

            if ($index === 0 && $sample['addon'] !== null) {
                $addonInsert->execute([
                    $tenantId,
                    $productId,
                    $sample['addon'][0],
                    $sample['addon'][1],
                ]);
            }
        }

        $credentials[] = [
            'store' => $sample['name'],
            'email' => $sample['email'],
            'password' => $password,
            'location' => $sample['district'] . ' - ' . $sample['subdistrict'],
            'coordinates' => $sample['latitude'] . ', ' . $sample['longitude'],
        ];
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

fwrite(STDOUT, "Created " . count($credentials) . " DEMO stores and sample catalogs.\n");
fwrite(STDOUT, "Save these one-time demo owner passwords. Change them before real use.\n\n");

foreach ($credentials as $credential) {
    fwrite(STDOUT, "Store: {$credential['store']}\n");
    fwrite(STDOUT, "Login email: {$credential['email']}\n");
    fwrite(STDOUT, "Temporary password: {$credential['password']}\n");
    fwrite(STDOUT, "Sample location: {$credential['location']}\n");
    fwrite(STDOUT, "Approximate DEMO coordinates: {$credential['coordinates']}\n\n");
}

fwrite(STDOUT, "These are example stores/products and approximate map points, not verified business data.\n");
