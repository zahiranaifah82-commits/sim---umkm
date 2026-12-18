<?php
declare(strict_types=1);

function action_text(string $key, int $maxLength = 255): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $maxLength) {
        throw new DomainException('Lengkapi semua kolom wajib dengan panjang yang sesuai.');
    }
    return $value;
}

function action_email(string $key = 'email'): string
{
    $email = filter_var(action_text($key, 190), FILTER_VALIDATE_EMAIL);
    if ($email === false) {
        throw new DomainException('Format email tidak valid.');
    }
    return strtolower($email);
}

function action_password(): string
{
    $password = (string) ($_POST['password'] ?? '');
    if (strlen($password) < 8) {
        throw new DomainException('Kata sandi harus memiliki sedikitnya 8 karakter.');
    }
    return $password;
}

function action_coordinates(): array
{
    $latitude = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);

    $defaultLatitude = -5.3971;
    $defaultLongitude = 105.2668;

    if ($latitude === false || $longitude === false) {
        return [$defaultLatitude, $defaultLongitude];
    }

    if (!valid_city_coordinates((float) $latitude, (float) $longitude)) {
        return [$defaultLatitude, $defaultLongitude];
    }

    return [(float) $latitude, (float) $longitude];
}

function handle_action(string $action): void
{
    $successPage = match ($action) {
        'login', 'register_customer', 'register_tenant' => 'dashboard',
        'logout' => 'home',
        default => (string) ($_GET['page'] ?? 'home'),
    };
    try {
        perform_action($action);
    } catch (DomainException $exception) {
        $pdo = db();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $exception->getMessage());
        redirect_to((string) ($_GET['page'] ?? 'home'));
    } catch (PDOException $exception) {
        $pdo = db();
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log((string) $exception);
        $message = (string) $exception->getCode() === '23000'
            ? 'Data tersebut sudah terdaftar atau masih digunakan.'
            : 'Perubahan tidak dapat disimpan. Periksa koneksi database dan coba kembali.';
        flash('error', $message);
        redirect_to((string) ($_GET['page'] ?? 'home'));
    }
    redirect_to($successPage);
}

function perform_action(string $action): void
{
    $pdo = db();

    switch ($action) {
        case 'login':
            $email = action_email();
            $password = (string) ($_POST['password'] ?? '');
            $statement = $pdo->prepare(
                'SELECT id, tenant_id, name, email, password, role
                 FROM users WHERE email = ? AND status = "active" LIMIT 1'
            );
            $statement->execute([$email]);
            $user = $statement->fetch();
            if (!$user || !password_verify($password, $user['password'])) {
                throw new DomainException('Email atau kata sandi tidak sesuai.');
            }
            session_regenerate_id(true);
            unset($user['password']);
            $_SESSION['user'] = $user;
            flash('success', 'Selamat datang, ' . $user['name'] . '.');
            return;

        case 'logout':
            $_SESSION = [];
            session_regenerate_id(true);
            flash('success', 'Anda sudah keluar dari akun.');
            return;

        case 'register_customer':
            $name = action_text('name', 150);
            $email = action_email();
            $password = action_password();
            $statement = $pdo->prepare(
                'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, "customer")'
            );
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $pdo->lastInsertId(),
                'tenant_id' => null,
                'name' => $name,
                'email' => $email,
                'role' => 'customer',
            ];
            flash('success', 'Akun pelanggan berhasil dibuat.');
            return;

        case 'register_tenant':
            $name = action_text('store_name', 150);
            $owner = action_text('owner_name', 150);
            $phone = action_text('phone', 30);
            $email = action_email();
            $password = action_password();
            $address = action_text('address_detail', 255);
            $districtId = filter_var($_POST['district_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$districtId) {
                throw new DomainException('Pilih kecamatan dan kelurahan yang tersedia.');
            }
            $districtCheck = $pdo->prepare('SELECT id FROM districts WHERE id = ?');
            $districtCheck->execute([$districtId]);
            if (!$districtCheck->fetch()) {
                throw new DomainException('Pilih kecamatan dan kelurahan yang tersedia.');
            }
            [$latitude, $longitude] = action_coordinates();

            $slugBase = slugify($name);
            $slug = $slugBase;
            $suffix = 2;
            $slugCheck = $pdo->prepare('SELECT id FROM tenants WHERE slug = ?');
            while (true) {
                $slugCheck->execute([$slug]);
                if (!$slugCheck->fetch()) {
                    break;
                }
                $slug = $slugBase . '-' . $suffix++;
            }

            $pdo->beginTransaction();
            $tenantInsert = $pdo->prepare(
                'INSERT INTO tenants (name, slug, owner_name, phone, email, subscription_status)
                 VALUES (?, ?, ?, ?, ?, "trial")'
            );
            $tenantInsert->execute([$name, $slug, $owner, $phone, $email]);
            $newTenantId = (int) $pdo->lastInsertId();
            $userInsert = $pdo->prepare(
                'INSERT INTO users (tenant_id, name, email, password, role)
                 VALUES (?, ?, ?, ?, "tenant_admin")'
            );
            $userInsert->execute([
                $newTenantId,
                $owner,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            $newUserId = (int) $pdo->lastInsertId();
            $locationInsert = $pdo->prepare(
                'INSERT INTO merchant_locations
                 (tenant_id, district_id, address_detail, latitude, longitude)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $locationInsert->execute([
                $newTenantId,
                $districtId,
                $address,
                $latitude,
                $longitude,
            ]);
            $pdo->commit();
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $newUserId,
                'tenant_id' => $newTenantId,
                'name' => $owner,
                'email' => $email,
                'role' => 'tenant_admin',
            ];
            flash('success', 'Toko terdaftar. Tambahkan produk untuk mulai menerima pesanan.');
            return;

        case 'create_category':
            $user = require_roles(['tenant_admin', 'staff']);
            $insert = $pdo->prepare('INSERT INTO categories (tenant_id, name) VALUES (?, ?)');
            $insert->execute([(int) $user['tenant_id'], action_text('name', 100)]);
            flash('success', 'Kategori berhasil ditambahkan.');
            return;

        case 'create_product':
            $user = require_roles(['tenant_admin', 'staff']);
            $tenantId = (int) $user['tenant_id'];
            $name = action_text('name', 150);
            $description = trim((string) ($_POST['description'] ?? ''));
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $stock = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
            if ($price === false || $price < 0 || $stock === false || $stock < 0) {
                throw new DomainException('Harga dan stok harus berupa angka nol atau lebih.');
            }
            if ($imageUrl !== '' && !valid_product_image_reference($imageUrl)) {
                throw new DomainException('Tautan gambar tidak valid.');
            }
            if ($categoryId) {
                $categoryCheck = $pdo->prepare(
                    'SELECT id FROM categories WHERE id = ? AND tenant_id = ?'
                );
                $categoryCheck->execute([$categoryId, $tenantId]);
                if (!$categoryCheck->fetch()) {
                    throw new DomainException('Kategori tidak ditemukan di toko Anda.');
                }
            } else {
                $categoryId = null;
            }
            $pdo->beginTransaction();
            $insert = $pdo->prepare(
                'INSERT INTO products (tenant_id, category_id, name, description, price, image_url, is_available)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->execute([
                $tenantId, $categoryId, $name, $description, $price, $imageUrl ?: null, $stock > 0 ? 1 : 0,
            ]);
            $productId = (int) $pdo->lastInsertId();
            $stockInsert = $pdo->prepare(
                'INSERT INTO inventories (tenant_id, product_id, stock_quantity) VALUES (?, ?, ?)'
            );
            $stockInsert->execute([$tenantId, $productId, $stock]);
            $addonName = trim((string) ($_POST['addon_name'] ?? ''));
            if ($addonName !== '') {
                $addonPrice = filter_var($_POST['addon_price'] ?? '0', FILTER_VALIDATE_FLOAT);
                if ($addonPrice === false || $addonPrice < 0) {
                    throw new DomainException('Harga tambahan harus berupa angka nol atau lebih.');
                }
                $addonInsert = $pdo->prepare(
                    'INSERT INTO product_addons (tenant_id, product_id, name, additional_price)
                     VALUES (?, ?, ?, ?)'
                );
                $addonInsert->execute([$tenantId, $productId, mb_substr($addonName, 0, 120), $addonPrice]);
            }
            $pdo->commit();
            flash('success', 'Produk dan stok awal berhasil disimpan.');
            return;

        case 'update_stock':
            $user = require_roles(['tenant_admin', 'staff']);
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            $stock = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || $stock === false || $stock < 0) {
                throw new DomainException('Produk dan jumlah stok tidak valid.');
            }
            $update = $pdo->prepare(
                'UPDATE inventories SET stock_quantity = ? WHERE product_id = ? AND tenant_id = ?'
            );
            $update->execute([$stock, $productId, (int) $user['tenant_id']]);
            if ($update->rowCount() === 0) {
                $check = $pdo->prepare(
                    'SELECT id FROM inventories WHERE product_id = ? AND tenant_id = ?'
                );
                $check->execute([$productId, (int) $user['tenant_id']]);
                if (!$check->fetch()) {
                    throw new DomainException('Produk tidak ditemukan di toko Anda.');
                }
            }
            $availability = $pdo->prepare(
                'UPDATE products SET is_available = ? WHERE id = ? AND tenant_id = ?'
            );
            $availability->execute([$stock > 0 ? 1 : 0, $productId, (int) $user['tenant_id']]);
            flash('success', 'Stok produk diperbarui.');
            return;

        case 'update_product':
            $user = require_roles(['tenant_admin', 'staff']);
            $tenantId = (int) $user['tenant_id'];
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            $name = action_text('name', 150);
            $description = trim((string) ($_POST['description'] ?? ''));
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
            $isAvailable = filter_var($_POST['is_available'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || $price === false || $price < 0
                || !in_array($isAvailable, [0, 1], true)) {
                throw new DomainException('Data produk tidak valid.');
            }
            if ($imageUrl !== '' && !valid_product_image_reference($imageUrl)) {
                throw new DomainException('Tautan gambar tidak valid.');
            }
            if ($categoryId) {
                $categoryCheck = $pdo->prepare(
                    'SELECT id FROM categories WHERE id = ? AND tenant_id = ?'
                );
                $categoryCheck->execute([$categoryId, $tenantId]);
                if (!$categoryCheck->fetch()) {
                    throw new DomainException('Kategori tidak ditemukan di toko Anda.');
                }
            } else {
                $categoryId = null;
            }
            $stockQuery = $pdo->prepare(
                'SELECT stock_quantity FROM inventories WHERE product_id = ? AND tenant_id = ?'
            );
            $stockQuery->execute([$productId, $tenantId]);
            $stock = $stockQuery->fetch();
            if (!$stock) {
                throw new DomainException('Produk tidak ditemukan di toko Anda.');
            }
            $update = $pdo->prepare(
                'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?,
                    image_url = ?, is_available = ?
                 WHERE id = ? AND tenant_id = ?'
            );
            $update->execute([
                $categoryId,
                $name,
                $description,
                $price,
                $imageUrl ?: null,
                $isAvailable && (int) $stock['stock_quantity'] > 0 ? 1 : 0,
                $productId,
                $tenantId,
            ]);
            flash('success', 'Informasi produk diperbarui.');
            return;

        case 'create_user':
            $user = require_roles(['tenant_admin']);
            $name = action_text('name', 150);
            $email = action_email();
            $password = action_password();
            $role = (string) ($_POST['role'] ?? '');
            if (!in_array($role, ['staff', 'courier'], true)) {
                throw new DomainException('Peran akun toko tidak valid.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO users (tenant_id, name, email, password, role)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([
                (int) $user['tenant_id'],
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
            ]);
            flash('success', 'Akun ' . role_label($role) . ' berhasil dibuat.');
            return;

        case 'place_order':
            $user = require_roles(['customer']);
            $slug = action_text('slug', 180);
            $tenantQuery = $pdo->prepare(
                'SELECT t.id, t.name, t.subscription_status,
                        ml.id AS location_id, ml.latitude, ml.longitude, ml.district_id
                 FROM tenants t
                 JOIN merchant_locations ml ON ml.tenant_id = t.id AND ml.is_active = 1
                 WHERE t.slug = ? AND t.subscription_status IN ("trial", "active")
                 ORDER BY ml.id LIMIT 1'
            );
            $tenantQuery->execute([$slug]);
            $shop = $tenantQuery->fetch();
            if (!$shop) {
                throw new DomainException('Toko tidak tersedia untuk pemesanan.');
            }
            $tenantId = (int) $shop['id'];
            [$deliveryLatitude, $deliveryLongitude] = action_coordinates();
            $deliveryAddress = trim((string) ($_POST['delivery_address'] ?? ''));
            if ($deliveryAddress === '') {
                $deliveryAddress = sprintf('Lokasi GPS otomatis (%.6f, %.6f)', $deliveryLatitude, $deliveryLongitude);
            }
            if (mb_strlen($deliveryAddress) > 500) {
                throw new DomainException('Alamat tujuan terlalu panjang.');
            }
            $deliveryDistrictId = filter_var($_POST['delivery_district_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$deliveryDistrictId) {
                $deliveryDistrictId = filter_var($shop['district_id'] ?? null, FILTER_VALIDATE_INT);
            }
            if (!$deliveryDistrictId) {
                $fallbackDistrict = $pdo->query('SELECT id FROM districts ORDER BY id LIMIT 1')->fetch();
                $deliveryDistrictId = $fallbackDistrict ? (int) $fallbackDistrict['id'] : null;
            }
            if (!$deliveryDistrictId) {
                throw new DomainException('Data wilayah pengantaran belum tersedia.');
            }
            $districtCheck = $pdo->prepare('SELECT id FROM districts WHERE id = ?');
            $districtCheck->execute([$deliveryDistrictId]);
            if (!$districtCheck->fetch()) {
                throw new DomainException('Wilayah tujuan tidak ditemukan.');
            }
            $method = (string) ($_POST['payment_method'] ?? '');
            if (!in_array($method, ['qris', 'ewallet', 'cash', 'manual_transfer'], true)) {
                throw new DomainException('Metode pembayaran tidak valid.');
            }
            $cart = $_POST['items'] ?? [];
            if (!is_array($cart) || $cart === []) {
                throw new DomainException('Pilih setidaknya satu produk.');
            }

            $items = [];
            $subtotal = 0.0;
            $productQuery = $pdo->prepare(
                'SELECT p.id, p.name, p.price, p.is_available, i.stock_quantity
                 FROM products p
                 JOIN inventories i ON i.product_id = p.id AND i.tenant_id = p.tenant_id
                 WHERE p.id = ? AND p.tenant_id = ?'
            );
            $addonQuery = $pdo->prepare(
                'SELECT id, name, additional_price FROM product_addons
                 WHERE id = ? AND product_id = ? AND tenant_id = ?'
            );
            foreach ($cart as $rawProductId => $rawQuantity) {
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                if (!$productId || $quantity === false || $quantity < 0 || $quantity > 99) {
                    throw new DomainException('Jumlah atau produk pada keranjang tidak valid.');
                }
                if ($quantity === 0) {
                    continue;
                }
                $productQuery->execute([$productId, $tenantId]);
                $product = $productQuery->fetch();
                if (!$product || !(int) $product['is_available'] || (int) $product['stock_quantity'] < $quantity) {
                    throw new DomainException('Stok produk berubah atau tidak mencukupi. Perbarui keranjang Anda.');
                }
                $selectedAddons = $_POST['addons'][$productId] ?? [];
                if (!is_array($selectedAddons)) {
                    $selectedAddons = [];
                }
                $addons = [];
                $addonIds = [];
                foreach ($selectedAddons as $rawAddonId) {
                    $addonId = filter_var($rawAddonId, FILTER_VALIDATE_INT);
                    if ($addonId === false || $addonId < 1) {
                        throw new DomainException('Opsi tambahan produk tidak valid.');
                    }
                    $addonIds[] = $addonId;
                }
                $addonIds = array_unique($addonIds);
                foreach ($addonIds as $addonId) {
                    if ($addonId < 1) {
                        continue;
                    }
                    $addonQuery->execute([$addonId, $productId, $tenantId]);
                    $addon = $addonQuery->fetch();
                    if (!$addon) {
                        throw new DomainException('Opsi tambahan produk tidak valid.');
                    }
                    $addons[] = $addon;
                }
                $unitTotal = (float) $product['price'];
                foreach ($addons as $addon) {
                    $unitTotal += (float) $addon['additional_price'];
                }
                $subtotal += $unitTotal * $quantity;
                $items[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'addons' => $addons,
                ];
            }
            if ($items === []) {
                throw new DomainException('Pilih produk dengan jumlah yang valid.');
            }

            $distance = distance_km(
                (float) $shop['latitude'],
                (float) $shop['longitude'],
                $deliveryLatitude,
                $deliveryLongitude
            );
            $deliveryFee = max(
                (float) app_config('minimum_delivery_fee'),
                ceil($distance) * (float) app_config('delivery_fee_per_km')
            );
            $total = $subtotal + $deliveryFee;
            $invoice = sprintf('INV-%s-%04d-%s', date('Ymd'), $tenantId, strtoupper(bin2hex(random_bytes(3))));

            $pdo->beginTransaction();
            $orderInsert = $pdo->prepare(
                'INSERT INTO orders
                 (tenant_id, customer_id, invoice_number, subtotal_price, delivery_fee, total_price,
                  delivery_address, delivery_district_id, delivery_latitude, delivery_longitude)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $orderInsert->execute([
                $tenantId, (int) $user['id'], $invoice, $subtotal, $deliveryFee, $total,
                $deliveryAddress, $deliveryDistrictId, $deliveryLatitude, $deliveryLongitude,
            ]);
            $orderId = (int) $pdo->lastInsertId();
            $itemInsert = $pdo->prepare(
                'INSERT INTO order_items (tenant_id, order_id, product_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $itemAddonInsert = $pdo->prepare(
                'INSERT INTO order_item_addons
                 (tenant_id, order_item_id, addon_id, addon_name, additional_price)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($items as $item) {
                $itemInsert->execute([
                    $tenantId,
                    $orderId,
                    (int) $item['product']['id'],
                    $item['quantity'],
                    (float) $item['product']['price'],
                ]);
                $orderItemId = (int) $pdo->lastInsertId();
                foreach ($item['addons'] as $addon) {
                    $itemAddonInsert->execute([
                        $tenantId,
                        $orderItemId,
                        (int) $addon['id'],
                        $addon['name'],
                        (float) $addon['additional_price'],
                    ]);
                }
            }
            $paymentInsert = $pdo->prepare(
                'INSERT INTO payments (tenant_id, order_id, amount, payment_method)
                 VALUES (?, ?, ?, ?)'
            );
            $paymentInsert->execute([$tenantId, $orderId, $total, $method]);
            $pdo->commit();
            flash('success', 'Pesanan ' . $invoice . ' berhasil dibuat. Pantau statusnya di halaman Pesanan saya.');
            redirect_to('orders');

        case 'update_order':
            $user = require_roles(['tenant_admin', 'staff', 'courier', 'customer', 'super_admin']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            $nextStatus = (string) ($_POST['order_status'] ?? '');
            if (!$orderId) {
                throw new DomainException('Pesanan tidak valid.');
            }
            $select = 'SELECT * FROM orders WHERE id = ?';
            $params = [$orderId];
            if ($user['role'] === 'customer') {
                $select .= ' AND customer_id = ?';
                $params[] = (int) $user['id'];
            } elseif ($user['role'] === 'courier') {
                $select .= ' AND courier_id = ?';
                $params[] = (int) $user['id'];
            } elseif ($user['role'] !== 'super_admin') {
                $select .= ' AND tenant_id = ?';
                $params[] = (int) $user['tenant_id'];
            }
            $orderQuery = $pdo->prepare($select . ' FOR UPDATE');
            $pdo->beginTransaction();
            $orderQuery->execute($params);
            $order = $orderQuery->fetch();
            if (!$order) {
                throw new DomainException('Pesanan tidak ditemukan atau bukan milik akun Anda.');
            }
            $transitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['cooking', 'cancelled'],
                'cooking' => ['ready_for_pickup', 'cancelled'],
                'ready_for_pickup' => ['on_delivery', 'cancelled'],
                'on_delivery' => ['completed'],
                'completed' => [],
                'cancelled' => [],
            ];
            if (!in_array($nextStatus, $transitions[$order['order_status']] ?? [], true)) {
                throw new DomainException('Perubahan status pesanan tidak diizinkan.');
            }
            if ($user['role'] === 'customer' && $nextStatus !== 'cancelled') {
                throw new DomainException('Pelanggan hanya dapat membatalkan pesanan yang masih menunggu konfirmasi.');
            }
            if ($user['role'] === 'courier'
                && !in_array([$order['order_status'], $nextStatus], [['ready_for_pickup', 'on_delivery'], ['on_delivery', 'completed']], true)) {
                throw new DomainException('Kurir hanya dapat memulai atau menyelesaikan pengantaran.');
            }
            if ($nextStatus === 'on_delivery' && empty($order['courier_id'])) {
                throw new DomainException('Tugaskan kurir sebelum memulai pengantaran.');
            }

            if ($nextStatus === 'confirmed') {
                $itemsQuery = $pdo->prepare(
                    'SELECT product_id, quantity FROM order_items WHERE order_id = ? AND tenant_id = ?'
                );
                $itemsQuery->execute([$orderId, (int) $order['tenant_id']]);
                $stockQuery = $pdo->prepare(
                    'SELECT stock_quantity FROM inventories
                     WHERE product_id = ? AND tenant_id = ? FOR UPDATE'
                );
                $stockUpdate = $pdo->prepare(
                    'UPDATE inventories SET stock_quantity = stock_quantity - ?
                     WHERE product_id = ? AND tenant_id = ? AND stock_quantity >= ?'
                );
                foreach ($itemsQuery->fetchAll() as $item) {
                    $stockQuery->execute([(int) $item['product_id'], (int) $order['tenant_id']]);
                    $stock = $stockQuery->fetch();
                    if (!$stock || (int) $stock['stock_quantity'] < (int) $item['quantity']) {
                        throw new DomainException('Stok tidak cukup untuk mengonfirmasi pesanan ini.');
                    }
                    $stockUpdate->execute([
                        (int) $item['quantity'],
                        (int) $item['product_id'],
                        (int) $order['tenant_id'],
                        (int) $item['quantity'],
                    ]);
                    $availableUpdate = $pdo->prepare(
                        'UPDATE products SET is_available = IF(
                            (SELECT stock_quantity FROM inventories WHERE product_id = ? AND tenant_id = ?) > 0, 1, 0
                         ) WHERE id = ? AND tenant_id = ?'
                    );
                    $availableUpdate->execute([
                        (int) $item['product_id'],
                        (int) $order['tenant_id'],
                        (int) $item['product_id'],
                        (int) $order['tenant_id'],
                    ]);
                }
            }

            if ($nextStatus === 'cancelled'
                && in_array($order['order_status'], ['confirmed', 'cooking', 'ready_for_pickup'], true)) {
                $itemsQuery = $pdo->prepare(
                    'SELECT product_id, quantity FROM order_items WHERE order_id = ? AND tenant_id = ?'
                );
                $itemsQuery->execute([$orderId, (int) $order['tenant_id']]);
                $restoreStock = $pdo->prepare(
                    'UPDATE inventories SET stock_quantity = stock_quantity + ?
                     WHERE product_id = ? AND tenant_id = ?'
                );
                $markAvailable = $pdo->prepare(
                    'UPDATE products SET is_available = 1 WHERE id = ? AND tenant_id = ?'
                );
                foreach ($itemsQuery->fetchAll() as $item) {
                    $restoreStock->execute([
                        (int) $item['quantity'],
                        (int) $item['product_id'],
                        (int) $order['tenant_id'],
                    ]);
                    $markAvailable->execute([(int) $item['product_id'], (int) $order['tenant_id']]);
                }
            }

            if ($nextStatus === 'completed') {
                $income = $pdo->prepare(
                    'INSERT INTO transactions_ledger (tenant_id, type, amount, description, reference_id)
                     VALUES (?, "income", ?, ?, ?)'
                );
                $income->execute([
                    (int) $order['tenant_id'],
                    (float) $order['subtotal_price'],
                    'Penerimaan penjualan ' . $order['invoice_number'],
                    $orderId,
                ]);
                $paid = $pdo->prepare(
                    'UPDATE payments SET payment_status = "paid", paid_at = NOW()
                     WHERE order_id = ? AND tenant_id = ? AND payment_method = "cash"'
                );
                $paid->execute([$orderId, (int) $order['tenant_id']]);
            }
            if ($nextStatus === 'cancelled') {
                $refund = $pdo->prepare(
                    'UPDATE payments SET payment_status = IF(payment_status = "paid", "refunded", "failed")
                     WHERE order_id = ? AND tenant_id = ? AND payment_status IN ("paid", "pending")'
                );
                $refund->execute([$orderId, (int) $order['tenant_id']]);
            }
            $update = $pdo->prepare('UPDATE orders SET order_status = ? WHERE id = ? AND tenant_id = ?');
            $update->execute([$nextStatus, $orderId, (int) $order['tenant_id']]);
            $pdo->commit();
            flash('success', 'Status pesanan diperbarui menjadi ' . order_status_label($nextStatus) . '.');
            return;

        case 'claim_order':
            $user = require_roles(['courier']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$orderId || empty($user['tenant_id'])) {
                throw new DomainException('Akun kurir harus terhubung ke tenant untuk mengambil pesanan.');
            }
            $claim = $pdo->prepare(
                'UPDATE orders SET courier_id = ?
                 WHERE id = ? AND tenant_id = ? AND order_status = "ready_for_pickup" AND courier_id IS NULL'
            );
            $claim->execute([(int) $user['id'], $orderId, (int) $user['tenant_id']]);
            if ($claim->rowCount() !== 1) {
                throw new DomainException('Pesanan sudah diambil kurir lain atau belum siap diantar.');
            }
            flash('success', 'Pesanan berhasil ditugaskan kepada Anda.');
            return;

        case 'assign_courier':
            $user = require_roles(['tenant_admin', 'staff']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            $courierId = filter_var($_POST['courier_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$orderId || !$courierId) {
                throw new DomainException('Pilih pesanan dan kurir yang valid.');
            }
            $assign = $pdo->prepare(
                'UPDATE orders o
                 JOIN users u ON u.id = ? AND u.tenant_id = o.tenant_id AND u.role = "courier" AND u.status = "active"
                 SET o.courier_id = u.id
                 WHERE o.id = ? AND o.tenant_id = ? AND o.order_status = "ready_for_pickup"'
            );
            $assign->execute([$courierId, $orderId, (int) $user['tenant_id']]);
            if ($assign->rowCount() !== 1) {
                throw new DomainException('Kurir atau pesanan tidak sesuai, atau pesanan belum siap diambil.');
            }
            flash('success', 'Kurir berhasil ditugaskan.');
            return;

        case 'mark_payment_paid':
            $user = require_roles(['tenant_admin', 'staff']);
            $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$orderId) {
                throw new DomainException('Pesanan tidak valid.');
            }
            $paid = $pdo->prepare(
                'UPDATE payments p JOIN orders o ON o.id = p.order_id AND o.tenant_id = p.tenant_id
                 SET p.payment_status = "paid", p.paid_at = NOW()
                 WHERE p.order_id = ? AND p.tenant_id = ? AND p.payment_status = "pending"'
            );
            $paid->execute([$orderId, (int) $user['tenant_id']]);
            if ($paid->rowCount() !== 1) {
                throw new DomainException('Pembayaran tidak ditemukan atau sudah diproses.');
            }
            flash('success', 'Pembayaran ditandai lunas. Pastikan dana sudah diterima secara manual.');
            return;

        case 'add_expense':
            $user = require_roles(['tenant_admin', 'staff']);
            $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
            $description = action_text('description', 255);
            if ($amount === false || $amount <= 0) {
                throw new DomainException('Nominal pengeluaran harus lebih besar dari nol.');
            }
            $insert = $pdo->prepare(
                'INSERT INTO transactions_ledger (tenant_id, type, amount, description)
                 VALUES (?, "expense", ?, ?)'
            );
            $insert->execute([(int) $user['tenant_id'], $amount, $description]);
            flash('success', 'Pengeluaran dicatat.');
            return;

        case 'update_tenant_status':
            require_roles(['super_admin']);
            $tenantId = filter_var($_POST['tenant_id'] ?? null, FILTER_VALIDATE_INT);
            $status = (string) ($_POST['subscription_status'] ?? '');
            if (!$tenantId || !in_array($status, ['trial', 'active', 'suspended', 'expired'], true)) {
                throw new DomainException('Tenant atau status tidak valid.');
            }
            $update = $pdo->prepare('UPDATE tenants SET subscription_status = ? WHERE id = ?');
            $update->execute([$status, $tenantId]);
            flash('success', 'Status tenant diperbarui.');
            return;

        default:
            throw new DomainException('Aksi tidak dikenali.');
    }
}
