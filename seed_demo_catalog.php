<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/bootstrap.php';

$catalogs = [
    [
        'slug' => 'pempek-siger-demo',
        'name' => 'Pempek Siger Lampung',
        'address' => 'Lokasi contoh sekitar Way Halim Permai, Bandar Lampung',
        'products' => [
            [
                'previous' => 'Pempek Kapal Selam Demo',
                'name' => 'Pempek Kapal Selam',
                'category' => 'Pempek',
                'description' => 'Pempek ikan isi telur, disajikan dengan cuko. Menu contoh; sesuaikan resep dan harga.',
                'price' => 18000,
                'stock' => 25,
                'image' => 'assets/products/pempek.svg',
                'addons' => [['Extra Cuko', 2000], ['Extra Timun', 1000]],
            ],
            [
                'previous' => 'Pempek Lenjer Demo',
                'name' => 'Pempek Lenjer',
                'category' => 'Pempek',
                'description' => 'Pempek lenjer dengan cuko khas. Menu contoh; sesuaikan resep dan harga.',
                'price' => 12000,
                'stock' => 30,
                'image' => 'assets/products/pempek.svg',
                'addons' => [['Extra Cuko', 2000]],
            ],
            [
                'name' => 'Pempek Adaan',
                'category' => 'Pempek',
                'description' => 'Pempek berbentuk bulat dengan tekstur gurih. Menu contoh untuk katalog UMKM Lampung.',
                'price' => 4000,
                'stock' => 35,
                'image' => 'assets/products/pempek.svg',
                'addons' => [['Extra Cuko', 2000]],
            ],
            [
                'name' => 'Pempek Kulit Crispy',
                'category' => 'Pempek',
                'description' => 'Pempek kulit goreng renyah dengan cuko terpisah. Menu contoh; sesuaikan resep.',
                'price' => 6000,
                'stock' => 25,
                'image' => 'assets/products/pempek.svg',
                'addons' => [['Extra Cuko', 2000]],
            ],
            [
                'name' => 'Tekwan Kuah Udang',
                'category' => 'Menu Berkuah',
                'description' => 'Tekwan ikan dengan kuah hangat, soun, dan taburan bawang goreng.',
                'price' => 18000,
                'stock' => 20,
                'image' => 'assets/products/tekwan.svg',
                'addons' => [['Extra Sambal', 1000]],
            ],
            [
                'name' => 'Model Ikan',
                'category' => 'Menu Berkuah',
                'description' => 'Model ikan dengan kuah gurih, soun, dan pelengkap segar.',
                'price' => 18000,
                'stock' => 20,
                'image' => 'assets/products/tekwan.svg',
                'addons' => [['Extra Sambal', 1000]],
            ],
        ],
    ],
    [
        'slug' => 'kedai-kopi-kedaton-demo',
        'name' => 'Kedai Kopi Kedaton',
        'address' => 'Lokasi contoh sekitar Kedaton, Bandar Lampung',
        'products' => [
            [
                'previous' => 'Kopi Susu Demo',
                'name' => 'Es Kopi Susu Gula Aren',
                'category' => 'Kopi',
                'description' => 'Espresso, susu, dan gula aren; racikan menu contoh yang populer di kedai kopi.',
                'price' => 18000,
                'stock' => 30,
                'image' => 'assets/products/kopi-susu.svg',
                'addons' => [['Extra Shot Espresso', 5000], ['Less Sugar', 0]],
            ],
            [
                'previous' => 'Es Kopi Demo',
                'name' => 'Es Kopi Pandan',
                'category' => 'Kopi',
                'description' => 'Kopi susu dengan aroma pandan untuk pilihan kopi dingin.',
                'price' => 20000,
                'stock' => 25,
                'image' => 'assets/products/kopi-susu.svg',
                'addons' => [['Extra Shot Espresso', 5000]],
            ],
            [
                'name' => 'Matcha Latte',
                'category' => 'Non-Kopi',
                'description' => 'Minuman matcha dan susu dingin dengan warna lapisan cantik.',
                'price' => 22000,
                'stock' => 25,
                'image' => 'assets/products/matcha.svg',
                'addons' => [['Extra Matcha', 5000]],
            ],
            [
                'name' => 'Strawberry Matcha',
                'category' => 'Non-Kopi',
                'description' => 'Matcha, susu, dan stroberi. Menu contoh racikan warna-warni.',
                'price' => 25000,
                'stock' => 20,
                'image' => 'assets/products/matcha.svg',
                'addons' => [['Extra Matcha', 5000]],
            ],
            [
                'name' => 'Brown Sugar Boba',
                'category' => 'Non-Kopi',
                'description' => 'Susu dingin, sirup gula aren, dan boba kenyal.',
                'price' => 22000,
                'stock' => 25,
                'image' => 'assets/products/boba.svg',
                'addons' => [['Extra Boba', 4000]],
            ],
            [
                'name' => 'Thai Tea',
                'category' => 'Non-Kopi',
                'description' => 'Teh susu dingin dengan rasa teh yang khas.',
                'price' => 16000,
                'stock' => 25,
                'image' => 'assets/products/thaitea.svg',
                'addons' => [['Extra Jelly', 3000]],
            ],
            [
                'name' => 'Kopi Susu Pandan Cream',
                'category' => 'Kopi',
                'description' => 'Kopi susu pandan dengan sentuhan krim.',
                'price' => 22000,
                'stock' => 20,
                'image' => 'assets/products/kopi-susu.svg',
                'addons' => [['Extra Shot Espresso', 5000]],
            ],
        ],
    ],
    [
        'slug' => 'warung-pindang-teluk-betung-demo',
        'name' => 'Dapur Pindang Teluk Betung',
        'address' => 'Lokasi contoh sekitar Teluk Betung Selatan, Bandar Lampung',
        'products' => [
            [
                'previous' => 'Pindang Patin Demo',
                'name' => 'Pindang Patin Lampung',
                'category' => 'Pindang',
                'description' => 'Pindang patin berkuah rempah segar, disajikan dengan nasi.',
                'price' => 32000,
                'stock' => 20,
                'image' => 'assets/products/pindang.svg',
                'addons' => [['Extra Nasi', 5000]],
            ],
            [
                'previous' => 'Nasi Pindang Demo',
                'name' => 'Pindang Baung',
                'category' => 'Pindang',
                'description' => 'Pindang baung dengan kuah rempah dan nasi. Menu contoh; cek ketersediaan ikan.',
                'price' => 38000,
                'stock' => 15,
                'image' => 'assets/products/pindang.svg',
                'addons' => [['Extra Nasi', 5000]],
            ],
            [
                'name' => 'Seruit Ikan Sambal',
                'category' => 'Masakan Lampung',
                'description' => 'Inspirasi seruit Lampung dengan ikan dan sambal. Sesuaikan resep autentik toko.',
                'price' => 30000,
                'stock' => 20,
                'image' => 'assets/products/seruit.svg',
                'addons' => [['Extra Sambal', 3000]],
            ],
            [
                'name' => 'Paket Nasi Seruit',
                'category' => 'Masakan Lampung',
                'description' => 'Nasi dan lauk ikan dengan sambal; paket contoh untuk menu makan siang.',
                'price' => 35000,
                'stock' => 20,
                'image' => 'assets/products/seruit.svg',
                'addons' => [['Extra Nasi', 5000]],
            ],
            [
                'name' => 'Ayam Geprek Sambal Bawang',
                'category' => 'Menu Favorit',
                'description' => 'Ayam geprek renyah dengan sambal bawang dan nasi.',
                'price' => 22000,
                'stock' => 25,
                'image' => 'assets/products/ayam-geprek.svg',
                'addons' => [['Tambah Sambal', 3000], ['Extra Nasi', 5000]],
            ],
            [
                'name' => 'Ayam Geprek Keju',
                'category' => 'Menu Favorit',
                'description' => 'Ayam geprek dengan taburan keju dan sambal terpisah.',
                'price' => 27000,
                'stock' => 20,
                'image' => 'assets/products/ayam-geprek.svg',
                'addons' => [['Tambah Sambal', 3000]],
            ],
            [
                'name' => 'Es Kopi Susu Gula Aren',
                'category' => 'Minuman',
                'description' => 'Es kopi susu sebagai teman makan; ukuran dan tingkat manis dapat disesuaikan.',
                'price' => 18000,
                'stock' => 25,
                'image' => 'assets/products/kopi-susu.svg',
                'addons' => [['Less Sugar', 0]],
            ],
        ],
    ],
];

$pdo = db();
$tenantLookup = $pdo->prepare(
    'SELECT id FROM tenants WHERE slug = ? AND subscription_status IN ("trial", "active")'
);
$productLookup = $pdo->prepare(
    'SELECT id FROM products WHERE tenant_id = ? AND name = ?'
);
$productOrderCheck = $pdo->prepare(
    'SELECT COUNT(*) FROM order_items WHERE tenant_id = ? AND product_id = ?'
);
$categoryLookup = $pdo->prepare(
    'SELECT id FROM categories WHERE tenant_id = ? AND name = ?'
);
$categoryInsert = $pdo->prepare(
    'INSERT INTO categories (tenant_id, name) VALUES (?, ?)'
);

foreach ($catalogs as $catalog) {
    $tenantLookup->execute([$catalog['slug']]);
    $tenantId = (int) $tenantLookup->fetchColumn();
    if (!$tenantId) {
        throw new RuntimeException("Toko demo {$catalog['slug']} tidak ditemukan atau dinonaktifkan.");
    }

    foreach ($catalog['products'] as $product) {
        foreach (array_unique([$product['name'], $product['previous'] ?? $product['name']]) as $candidateName) {
            $productLookup->execute([$tenantId, $candidateName]);
            $productId = $productLookup->fetchColumn();
            if ($productId) {
                $productOrderCheck->execute([$tenantId, (int) $productId]);
                if ((int) $productOrderCheck->fetchColumn() > 0) {
                    throw new RuntimeException(
                        "Katalog tidak diubah: produk \"{$candidateName}\" sudah pernah dipesan. Pesanan demo lama perlu diarsipkan terlebih dahulu."
                    );
                }
            }
        }
    }
}

$basePath = dirname(__DIR__);
$productInsert = $pdo->prepare(
    'INSERT INTO products
       (tenant_id, category_id, name, description, price, image_url, is_available)
     VALUES (?, ?, ?, ?, ?, ?, 1)'
);
$productRename = $pdo->prepare(
    'UPDATE products SET name = ?, category_id = ?, description = ?, price = ?,
        image_url = ?, is_available = 1
     WHERE id = ? AND tenant_id = ?'
);
$inventoryInsert = $pdo->prepare(
    'INSERT IGNORE INTO inventories (tenant_id, product_id, stock_quantity) VALUES (?, ?, ?)'
);
$addonLookup = $pdo->prepare(
    'SELECT id FROM product_addons
     WHERE tenant_id = ? AND product_id = ? AND name = ?'
);
$addonInsert = $pdo->prepare(
    'INSERT INTO product_addons (tenant_id, product_id, name, additional_price)
     VALUES (?, ?, ?, ?)'
);
$tenantUpdate = $pdo->prepare(
    'UPDATE tenants SET name = ? WHERE id = ? AND subscription_status IN ("trial", "active")'
);
$locationUpdate = $pdo->prepare(
    'UPDATE merchant_locations SET address_detail = ?
     WHERE tenant_id = ? AND district_id = (
       SELECT id FROM districts WHERE district_name = ? ORDER BY id LIMIT 1
     )'
);

$counts = ['created' => 0, 'updated' => 0, 'images' => 0];
$pdo->beginTransaction();

try {
    foreach ($catalogs as $catalog) {
        $tenantLookup->execute([$catalog['slug']]);
        $tenantId = (int) $tenantLookup->fetchColumn();
        $tenantUpdate->execute([$catalog['name'], $tenantId]);
        $locationUpdate->execute([$catalog['address'], $tenantId, match ($catalog['slug']) {
            'pempek-siger-demo' => 'Way Halim',
            'kedai-kopi-kedaton-demo' => 'Kedaton',
            default => 'Teluk Betung Selatan',
        }]);

        foreach ($catalog['products'] as $product) {
            $categoryLookup->execute([$tenantId, $product['category']]);
            $categoryId = $categoryLookup->fetchColumn();
            if (!$categoryId) {
                $categoryInsert->execute([$tenantId, $product['category']]);
                $categoryId = $pdo->lastInsertId();
            }

            if (preg_match('/\Aassets\/products\/[a-z0-9_-]+\.svg\z/', $product['image']) !== 1
                || !is_file($basePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $product['image']))) {
                throw new RuntimeException("Gambar katalog tidak ditemukan: {$product['image']}");
            }

            $productLookup->execute([$tenantId, $product['previous'] ?? $product['name']]);
            $existingId = $productLookup->fetchColumn();
            if (!$existingId && isset($product['previous'])) {
                $productLookup->execute([$tenantId, $product['name']]);
                $existingId = $productLookup->fetchColumn();
            }

            if ($existingId) {
                $productRename->execute([
                    $product['name'],
                    $categoryId,
                    $product['description'],
                    $product['price'],
                    $product['image'],
                    (int) $existingId,
                    $tenantId,
                ]);
                $productId = (int) $existingId;
                $counts['updated']++;
            } else {
                $productInsert->execute([
                    $tenantId,
                    $categoryId,
                    $product['name'],
                    $product['description'],
                    $product['price'],
                    $product['image'],
                ]);
                $productId = (int) $pdo->lastInsertId();
                $counts['created']++;
            }

            $inventoryInsert->execute([$tenantId, $productId, $product['stock']]);

            foreach ($product['addons'] as [$addonName, $addonPrice]) {
                $addonLookup->execute([$tenantId, $productId, $addonName]);
                if (!$addonLookup->fetch()) {
                    $addonInsert->execute([$tenantId, $productId, $addonName, $addonPrice]);
                }
            }

            $counts['images']++;
        }
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

fwrite(STDOUT, "Catalog demo Bandar Lampung berhasil disiapkan.\n");
fwrite(STDOUT, "Produk baru: {$counts['created']}; produk diperbarui: {$counts['updated']}; gambar lokal: {$counts['images']}.\n");
fwrite(STDOUT, "Semua toko, alamat, harga, stok, dan menu ini untuk demonstrasi. Ganti sebelum menerima pesanan sungguhan.\n");
