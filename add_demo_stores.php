<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/helpers.php';

$storeTemplates = [
    ['Roti Bakar Malam', 'Roti Bakar', [
        ['Roti Cokelat Keju', 18000, 'pempek.svg'],
        ['Roti Pisang Cokelat', 16000, 'pempek.svg'],
        ['Roti Srikaya', 15000, 'pempek.svg'],
    ]],
    ['Seblak Jeletot', 'Seblak', [
        ['Seblak Original', 16000, 'pindang.svg'],
        ['Seblak Ceker', 20000, 'pindang.svg'],
        ['Seblak Komplit', 24000, 'pindang.svg'],
    ]],
    ['Dimsum Kukus', 'Dimsum', [
        ['Dimsum Ayam Isi 4', 18000, 'ayam-geprek.svg'],
        ['Dimsum Udang Isi 4', 22000, 'ayam-geprek.svg'],
        ['Dimsum Mentai Isi 4', 26000, 'ayam-geprek.svg'],
    ]],
    ['Martabak Mini', 'Martabak', [
        ['Martabak Mini Cokelat', 12000, 'pempek.svg'],
        ['Martabak Mini Keju', 14000, 'pempek.svg'],
        ['Martabak Mini Cokelat Keju', 16000, 'pempek.svg'],
    ]],
    ['Ayam Geprek Sambal', 'Ayam Geprek', [
        ['Geprek Sambal Bawang', 22000, 'ayam-geprek.svg'],
        ['Geprek Sambal Matah', 24000, 'ayam-geprek.svg'],
        ['Geprek Keju', 27000, 'ayam-geprek.svg'],
    ]],
    ['Bakso Aci', 'Bakso & Aci', [
        ['Bakso Aci Original', 16000, 'tekwan.svg'],
        ['Bakso Aci Ceker', 20000, 'tekwan.svg'],
        ['Bakso Aci Tulang Rangu', 22000, 'tekwan.svg'],
    ]],
    ['Mie Pedas', 'Mie', [
        ['Mie Pedas Level 1', 17000, 'pindang.svg'],
        ['Mie Pedas Level 3', 19000, 'pindang.svg'],
        ['Mie Pedas Komplit', 24000, 'pindang.svg'],
    ]],
    ['Pisang Nugget', 'Camilan', [
        ['Pisang Nugget Cokelat', 16000, 'pempek.svg'],
        ['Pisang Nugget Keju', 17000, 'pempek.svg'],
        ['Pisang Nugget Mix Topping', 20000, 'pempek.svg'],
    ]],
    ['Dessert Box', 'Dessert', [
        ['Dessert Box Cokelat', 22000, 'boba.svg'],
        ['Dessert Box Tiramisu', 24000, 'boba.svg'],
        ['Dessert Box Red Velvet', 24000, 'boba.svg'],
    ]],
    ['Sate Taichan', 'Sate & Grill', [
        ['Sate Taichan Ayam', 22000, 'ayam-geprek.svg'],
        ['Sate Taichan Kulit', 20000, 'ayam-geprek.svg'],
        ['Paket Taichan Nasi', 28000, 'ayam-geprek.svg'],
    ]],
    ['Salad Buah Segar', 'Salad & Buah', [
        ['Salad Buah Small', 18000, 'matcha.svg'],
        ['Salad Buah Regular', 26000, 'matcha.svg'],
        ['Salad Buah Keju', 30000, 'matcha.svg'],
    ]],
    ['Cireng Isi', 'Camilan', [
        ['Cireng Isi Ayam Pedas', 15000, 'pempek.svg'],
        ['Cireng Isi Keju', 15000, 'pempek.svg'],
        ['Cireng Isi Mix', 18000, 'pempek.svg'],
    ]],
    ['Rice Bowl', 'Rice Bowl', [
        ['Rice Bowl Ayam Teriyaki', 24000, 'ayam-geprek.svg'],
        ['Rice Bowl Ayam Sambal Matah', 25000, 'ayam-geprek.svg'],
        ['Rice Bowl Beef Black Pepper', 30000, 'ayam-geprek.svg'],
    ]],
    ['Burger Lokal', 'Burger', [
        ['Burger Beef Original', 22000, 'ayam-geprek.svg'],
        ['Burger Crispy Chicken', 24000, 'ayam-geprek.svg'],
        ['Burger Double Cheese', 30000, 'ayam-geprek.svg'],
    ]],
    ['Sushi Rumahan', 'Sushi', [
        ['Sushi Roll Chicken', 24000, 'tekwan.svg'],
        ['Sushi Roll Kani', 26000, 'tekwan.svg'],
        ['Sushi Mentai', 30000, 'tekwan.svg'],
    ]],
    ['Tahu Crispy', 'Camilan', [
        ['Tahu Crispy Original', 12000, 'pempek.svg'],
        ['Tahu Crispy Balado', 14000, 'pempek.svg'],
        ['Tahu Crispy BBQ', 14000, 'pempek.svg'],
    ]],
    ['Jus Buah Segar', 'Minuman', [
        ['Jus Alpukat', 18000, 'matcha.svg'],
        ['Jus Mangga', 16000, 'matcha.svg'],
        ['Jus Buah Naga', 16000, 'matcha.svg'],
    ]],
    ['Thai Tea', 'Minuman', [
        ['Thai Tea Original', 14000, 'thaitea.svg'],
        ['Green Thai Tea', 16000, 'matcha.svg'],
        ['Thai Tea Boba', 19000, 'boba.svg'],
    ]],
    ['Boba Milk', 'Minuman', [
        ['Brown Sugar Boba', 22000, 'boba.svg'],
        ['Taro Milk Boba', 20000, 'boba.svg'],
        ['Milo Boba', 22000, 'boba.svg'],
    ]],
    ['Kopi Susu', 'Kopi', [
        ['Es Kopi Susu Gula Aren', 18000, 'kopi-susu.svg'],
        ['Es Kopi Pandan', 20000, 'kopi-susu.svg'],
        ['Kopi Susu Caramel', 22000, 'kopi-susu.svg'],
    ]],
    ['Es Teh Jumbo', 'Minuman', [
        ['Es Teh Original', 7000, 'thaitea.svg'],
        ['Es Teh Lemon', 12000, 'thaitea.svg'],
        ['Es Teh Leci', 15000, 'thaitea.svg'],
    ]],
    ['Roti Maryam', 'Roti & Camilan', [
        ['Roti Maryam Original', 12000, 'pempek.svg'],
        ['Roti Maryam Cokelat', 16000, 'pempek.svg'],
        ['Roti Maryam Kari', 18000, 'pempek.svg'],
    ]],
    ['Kebab', 'Kebab & Wrap', [
        ['Kebab Ayam', 18000, 'ayam-geprek.svg'],
        ['Kebab Sapi', 22000, 'ayam-geprek.svg'],
        ['Kebab Keju', 24000, 'ayam-geprek.svg'],
    ]],
    ['Keripik Pisang', 'Oleh-oleh', [
        ['Keripik Pisang Cokelat 150 g', 18000, 'pempek.svg'],
        ['Keripik Pisang Keju 150 g', 18000, 'pempek.svg'],
        ['Keripik Pisang Original 200 g', 20000, 'pempek.svg'],
    ]],
    ['Seruit Lampung', 'Masakan Lampung', [
        ['Paket Nasi Seruit', 35000, 'seruit.svg'],
        ['Seruit Ikan Sambal', 30000, 'seruit.svg'],
        ['Paket Seruit Komplit', 42000, 'seruit.svg'],
    ]],
    ['Pindang Lampung', 'Masakan Lampung', [
        ['Pindang Patin', 32000, 'pindang.svg'],
        ['Pindang Baung', 38000, 'pindang.svg'],
        ['Nasi Pindang Komplit', 40000, 'pindang.svg'],
    ]],
    ['Donat Empuk', 'Roti & Kue', [
        ['Donat Gula 3 pcs', 15000, 'pempek.svg'],
        ['Donat Cokelat 3 pcs', 18000, 'pempek.svg'],
        ['Donat Mix Topping 6 pcs', 30000, 'pempek.svg'],
    ]],
    ['Kue Basah', 'Kue Tradisional', [
        ['Kue Lapis 4 pcs', 12000, 'pempek.svg'],
        ['Klepon 6 pcs', 12000, 'pempek.svg'],
        ['Paket Jajan Pasar', 20000, 'pempek.svg'],
    ]],
    ['Nasi Uduk', 'Nasi & Lauk', [
        ['Nasi Uduk Telur', 18000, 'ayam-geprek.svg'],
        ['Nasi Uduk Ayam', 26000, 'ayam-geprek.svg'],
        ['Nasi Uduk Komplit', 30000, 'ayam-geprek.svg'],
    ]],
    ['Chicken Katsu', 'Rice Bowl', [
        ['Chicken Katsu Original', 25000, 'ayam-geprek.svg'],
        ['Chicken Katsu Curry', 29000, 'ayam-geprek.svg'],
        ['Chicken Katsu Sambal', 27000, 'ayam-geprek.svg'],
    ]],
];

$pdo = db();
$districts = $pdo->query(
    'SELECT id, district_name, subdistrict_name FROM districts ORDER BY id'
)->fetchAll();
if (!$districts) {
    throw new RuntimeException('Data wilayah kosong. Impor database/schema.sql terlebih dahulu.');
}

$stores = [];
foreach ($storeTemplates as $index => $template) {
    $district = $districts[$index % count($districts)];
    $number = $index + 1;
    $storeName = $template[0] . ' ' . $district['district_name'] . ' Demo';
    $slug = slugify($template[0] . '-' . $district['district_name'] . '-demo-' . $number);
    $stores[] = [
        'name' => $storeName,
        'slug' => $slug,
        'owner' => 'Pemilik Demo ' . $number,
        'phone' => '0800' . str_pad((string) $number, 7, '0', STR_PAD_LEFT),
        'email' => $slug . '@umkm-demo.test',
        'district_id' => (int) $district['id'],
        'district_name' => $district['district_name'],
        'subdistrict_name' => $district['subdistrict_name'],
        'address' => 'ALAMAT DEMO sekitar ' . $district['subdistrict_name'] . ', ' . $district['district_name'] . '. Ganti sebelum digunakan.',
        'latitude' => -5.44 + (($index % 15) * 0.008),
        'longitude' => 105.17 + (intdiv($index, 15) * 0.035) + (($index % 3) * 0.008),
        'category' => $template[1],
        'products' => $template[2],
    ];
}

$slugLookup = $pdo->prepare('SELECT id FROM tenants WHERE slug = ?');
$emailLookup = $pdo->prepare(
    'SELECT id FROM tenants WHERE email = ?
     UNION ALL SELECT id FROM users WHERE email = ? LIMIT 1'
);
foreach ($stores as $store) {
    $slugLookup->execute([$store['slug']]);
    $emailLookup->execute([$store['email'], $store['email']]);
    if ($slugLookup->fetch() || $emailLookup->fetch()) {
        throw new RuntimeException(
            "Slug/email toko demo sudah ada ({$store['slug']}). Tidak ada toko baru yang dibuat."
        );
    }
}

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
     (tenant_id, category_id, name, description, price, image_url, is_available)
     VALUES (?, ?, ?, ?, ?, ?, 1)'
);
$inventoryInsert = $pdo->prepare(
    'INSERT INTO inventories (tenant_id, product_id, stock_quantity) VALUES (?, ?, ?)'
);

$credentials = [];
$pdo->beginTransaction();
try {
    foreach ($stores as $store) {
        $tenantInsert->execute([
            $store['name'],
            $store['slug'],
            $store['owner'],
            $store['phone'],
            $store['email'],
        ]);
        $tenantId = (int) $pdo->lastInsertId();

        $password = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $userInsert->execute([
            $tenantId,
            $store['owner'],
            $store['email'],
            password_hash($password, PASSWORD_DEFAULT),
        ]);

        $locationInsert->execute([
            $tenantId,
            $store['district_id'],
            $store['address'],
            $store['latitude'],
            $store['longitude'],
        ]);

        $categoryInsert->execute([$tenantId, $store['category']]);
        $categoryId = (int) $pdo->lastInsertId();
        foreach ($store['products'] as $product) {
            $productInsert->execute([
                $tenantId,
                $categoryId,
                $product[0],
                'Menu contoh DEMO. Sesuaikan resep, harga, stok, dan ilustrasi dengan usaha sebenarnya.',
                $product[1],
                'assets/products/' . $product[2],
            ]);
            $productId = (int) $pdo->lastInsertId();
            $inventoryInsert->execute([$tenantId, $productId, 20]);
        }

        $credentials[] = [
            'store' => $store['name'],
            'email' => $store['email'],
            'password' => $password,
            'location' => $store['district_name'] . ' - ' . $store['subdistrict_name'],
        ];
    }
    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

fwrite(STDOUT, 'Berhasil membuat ' . count($credentials) . " toko demo baru, masing-masing dengan 3 produk.\n");
fwrite(STDOUT, "Simpan password berikut. Ini satu-satunya kesempatan untuk melihatnya.\n\n");
foreach ($credentials as $credential) {
    fwrite(STDOUT, "Toko: {$credential['store']}\n");
    fwrite(STDOUT, "Login: {$credential['email']}\n");
    fwrite(STDOUT, "Password: {$credential['password']}\n");
    fwrite(STDOUT, "Wilayah contoh: {$credential['location']}\n\n");
}
fwrite(STDOUT, "Semua akun, menu, alamat, stok, dan koordinat adalah data DEMO.\n");
