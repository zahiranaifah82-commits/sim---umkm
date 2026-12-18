<?php
$slug = (string) ($_GET['slug'] ?? '');
$shopQuery = $pdo->prepare(
    'SELECT t.id, t.name, t.slug, t.phone, t.subscription_status,
            ml.address_detail, ml.latitude, ml.longitude, d.district_name, d.subdistrict_name
     FROM tenants t
     JOIN merchant_locations ml ON ml.tenant_id = t.id AND ml.is_active = 1
     LEFT JOIN districts d ON d.id = ml.district_id
     WHERE t.slug = ? AND t.subscription_status IN ("trial", "active")
     ORDER BY ml.id LIMIT 1'
);
$shopQuery->execute([$slug]);
$shop = $shopQuery->fetch();
if (!$shop) {
    http_response_code(404);
    throw new DomainException('Toko tidak ditemukan atau sedang tidak menerima pesanan.');
}
$productsQuery = $pdo->prepare(
    'SELECT p.id, p.category_id, p.name, p.description, p.price, p.image_url,
            i.stock_quantity, c.name AS category_name
     FROM products p
     JOIN inventories i ON i.product_id = p.id AND i.tenant_id = p.tenant_id
     LEFT JOIN categories c ON c.id = p.category_id AND c.tenant_id = p.tenant_id
     WHERE p.tenant_id = ? AND p.is_available = 1 AND i.stock_quantity > 0
     ORDER BY c.name, p.name'
);
$productsQuery->execute([(int) $shop['id']]);
$products = $productsQuery->fetchAll();
$addonsQuery = $pdo->prepare(
    'SELECT id, product_id, name, additional_price FROM product_addons
     WHERE tenant_id = ? ORDER BY name'
);
$addonsQuery->execute([(int) $shop['id']]);
$addonsByProduct = [];
foreach ($addonsQuery->fetchAll() as $addon) {
    $addonsByProduct[(int) $addon['product_id']][] = $addon;
}
$districtList = districts();
$user = current_user();
?>
<section class="shop-banner">
    <div class="shop-avatar"><?= e(mb_strtoupper(mb_substr($shop['name'], 0, 1))) ?></div>
    <div>
        <span class="eyebrow">UMKM Bandar Lampung</span>
        <h1><?= e($shop['name']) ?></h1>
        <p><?= e($shop['address_detail']) ?> · <?= e($shop['district_name'] ?? '') ?></p>
    </div>
    <span class="status-pill status-open">Toko buka</span>
</section>
<div class="shop-layout">
    <section class="section shop-products">
        <div class="section-heading"><div><span class="eyebrow">Menu pilihan</span><h2>Produk</h2></div></div>
        <?php if (!$products): ?>
            <div class="panel empty-state"><h3>Produk belum tersedia</h3><p>Toko ini belum menambahkan produk yang siap dipesan.</p></div>
        <?php elseif (!$user || $user['role'] !== 'customer'): ?>
            <div class="product-list">
                <?php foreach ($products as $product): ?>
                    <article class="product-card">
                        <?php if ($product['image_url']): ?><img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" loading="lazy"><?php else: ?><div class="product-placeholder">✳</div><?php endif; ?>
                        <div class="product-info"><span class="card-kicker"><?= e($product['category_name'] ?? 'Menu') ?></span><h3><?= e($product['name']) ?></h3><p><?= e($product['description'] ?? '') ?></p><strong><?= money($product['price']) ?></strong></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="notice info">Masuk dengan akun pelanggan untuk membuat pesanan.</div>
        <?php else: ?>
            <form method="post" class="order-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="place_order">
                <input type="hidden" name="slug" value="<?= e($shop['slug']) ?>">
                <div class="product-list">
                    <?php foreach ($products as $product): ?>
                        <article class="product-card">
                            <?php if ($product['image_url']): ?><img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" loading="lazy"><?php else: ?><div class="product-placeholder">✳</div><?php endif; ?>
                            <div class="product-info">
                                <span class="card-kicker"><?= e($product['category_name'] ?? 'Menu') ?> · stok <?= (int) $product['stock_quantity'] ?></span>
                                <h3><?= e($product['name']) ?></h3>
                                <p><?= e($product['description'] ?? '') ?></p>
                                <div class="product-buy"><strong><?= money($product['price']) ?></strong><label class="quantity">Jumlah<input type="number" name="items[<?= (int) $product['id'] ?>]" value="0" min="0" max="<?= min(99, (int) $product['stock_quantity']) ?>"></label></div>
                                <?php foreach ($addonsByProduct[(int) $product['id']] ?? [] as $addon): ?>
                                    <label class="addon-option"><input type="checkbox" name="addons[<?= (int) $product['id'] ?>][]" value="<?= (int) $addon['id'] ?>"> <?= e($addon['name']) ?> <span>+<?= money($addon['additional_price']) ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <section class="panel checkout-panel">
                    <span class="eyebrow">Pengantaran</span><h2>Alamat tujuan</h2>
                    <div class="location-card">
                        <div class="location-icon">⌖</div>
                        <div>
                            <strong>Lokasi tujuan otomatis</strong>
                            <p class="muted small" id="location-status">Ketuk tombol untuk mendeteksi lokasi Anda.</p>
                        </div>
                        <button class="button button-outline button-small" type="button" id="use-geolocation">Deteksi lokasi</button>
                    </div>
                    <input type="hidden" name="delivery_address" id="delivery-address" value="">
                    <input type="hidden" name="delivery_district_id" id="delivery-district-id" value="<?= (int) ($districtList[0]['id'] ?? 0) ?>">
                    <input type="hidden" name="latitude" id="delivery-latitude" value="-5.3971">
                    <input type="hidden" name="longitude" id="delivery-longitude" value="105.2668">
                    <div class="distance-card">
                        <div><span class="muted small">Jarak ke toko</span><strong id="distance-result">Belum terdeteksi</strong></div>
                        <div><span class="muted small">Estimasi ongkir</span><strong id="delivery-fee-result">Rp 5.000</strong></div>
                    </div>
                    <p class="muted small">Alamat dan jarak dihitung otomatis dari lokasi GPS. Tidak perlu mengetik alamat manual.</p>
                    <label>Metode pembayaran
                        <select name="payment_method" required>
                            <option value="cash">Tunai / COD</option>
                            <option value="qris">QRIS (konfirmasi manual)</option>
                            <option value="ewallet">DANA (konfirmasi manual)</option>
                            <option value="manual_transfer">Transfer bank (konfirmasi manual)</option>
                        </select>
                    </label>
                    <?php foreach (['qris', 'ewallet', 'manual_transfer'] as $method): ?>
                        <?php $instructions = payment_instructions($method); ?>
                        <?php if ($instructions): ?>
                            <div class="payment-instructions" data-payment-instructions="<?= e($method) ?>" hidden>
                                <strong><?= e($instructions['title']) ?></strong>
                                <?php if (!empty($instructions['note'])): ?><p><?= e($instructions['note']) ?></p><?php endif; ?>
                                <?php if (!empty($instructions['account'])): ?><p>Nomor: <strong><?= e($instructions['account']) ?></strong><br>Atas nama: <?= e($instructions['owner']) ?></p><?php endif; ?>
                                <?php foreach ($instructions['accounts'] ?? [] as $account): ?>
                                    <p><strong><?= e($account['bank']) ?></strong><br>Nomor: <strong><?= e($account['account']) ?></strong><br>Atas nama: <?= e($account['owner']) ?></p>
                                <?php endforeach; ?>
                                <p class="muted small">Konfirmasi pembayaran dilakukan manual oleh toko. Pastikan nama penerima sesuai sebelum transfer.</p>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <button class="button button-wide" type="submit">Buat pesanan</button>
                    <p class="muted small">Pembayaran digital belum terhubung ke payment gateway. Konfirmasi penerimaan dilakukan oleh toko.</p>
                </section>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php if ($user && $user['role'] === 'customer'): ?>
    <script>
        const paymentMethod = document.querySelector('[name="payment_method"]');
        const paymentInstructions = document.querySelectorAll('[data-payment-instructions]');
        const updatePaymentInstructions = () => {
            paymentInstructions.forEach((element) => {
                element.hidden = element.dataset.paymentInstructions !== paymentMethod.value;
            });
        };
        if (paymentMethod) {
            paymentMethod.addEventListener('change', updatePaymentInstructions);
            updatePaymentInstructions();
        }

        const latitudeInput = document.getElementById('delivery-latitude');
        const longitudeInput = document.getElementById('delivery-longitude');
        const addressInput = document.getElementById('delivery-address');
        const locationStatus = document.getElementById('location-status');
        const locationCard = document.querySelector('.location-card');
        const geolocationButton = document.getElementById('use-geolocation');
        const distanceResult = document.getElementById('distance-result');
        const deliveryFeeResult = document.getElementById('delivery-fee-result');
        const defaultLat = -5.3971;
        const defaultLng = 105.2668;
        const shopLat = <?= json_encode((float) $shop['latitude']) ?>;
        const shopLng = <?= json_encode((float) $shop['longitude']) ?>;

        const distanceKm = (lat1, lng1, lat2, lng2) => {
            const radius = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLng = (lng2 - lng1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
            return radius * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        };

        const updateDistance = (lat, lng) => {
            const distance = distanceKm(shopLat, shopLng, lat, lng);
            const fee = Math.max(5000, Math.ceil(distance) * 3000);
            if (distanceResult) distanceResult.textContent = `${distance.toFixed(1)} km`;
            if (deliveryFeeResult) deliveryFeeResult.textContent = `Rp ${fee.toLocaleString('id-ID')}`;
        };

        const applyDefaultCoordinates = () => {
            if (latitudeInput) latitudeInput.value = String(defaultLat);
            if (longitudeInput) longitudeInput.value = String(defaultLng);
            if (addressInput) addressInput.value = 'Lokasi otomatis Bandar Lampung';
            if (locationStatus) locationStatus.textContent = 'Lokasi GPS tidak tersedia, memakai titik default Bandar Lampung.';
            updateDistance(defaultLat, defaultLng);
        };

        if (geolocationButton && latitudeInput && longitudeInput) {
            geolocationButton.addEventListener('click', () => {
                if (!navigator.geolocation) {
                    applyDefaultCoordinates();
                    return;
                }

                if (locationStatus) locationStatus.textContent = 'Mengambil lokasi Anda...';
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        const inBandarLampung = lat >= -5.5 && lat <= -5.3 && lng >= 105.15 && lng <= 105.35;
                        const usedLat = inBandarLampung ? lat : defaultLat;
                        const usedLng = inBandarLampung ? lng : defaultLng;
                        latitudeInput.value = String(usedLat);
                        longitudeInput.value = String(usedLng);
                        if (addressInput) addressInput.value = `Lokasi GPS otomatis (${usedLat.toFixed(6)}, ${usedLng.toFixed(6)})`;
                        updateDistance(usedLat, usedLng);
                        if (locationStatus) {
                            locationStatus.textContent = inBandarLampung
                                ? 'Lokasi Anda berhasil terdeteksi. Jarak dan ongkir sudah dihitung.'
                                : 'Lokasi Anda di luar wilayah demo, jadi dipakai lokasi default Bandar Lampung.';
                        }
                        if (locationCard) locationCard.classList.add('detected');
                    },
                    () => {
                        applyDefaultCoordinates();
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                );
            });
            window.addEventListener('load', () => geolocationButton.click(), { once: true });
        }
    </script>
<?php endif; ?>
