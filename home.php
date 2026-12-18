<?php
$shops = $pdo->query(
    'SELECT t.name, t.slug, t.subscription_status,
            ml.address_detail, d.district_name, d.subdistrict_name,
            (SELECT COUNT(*) FROM products p
             JOIN inventories i ON i.product_id = p.id AND i.tenant_id = p.tenant_id
             WHERE p.tenant_id = t.id AND p.is_available = 1 AND i.stock_quantity > 0) AS product_count
     FROM tenants t
     JOIN merchant_locations ml ON ml.tenant_id = t.id AND ml.is_active = 1
     LEFT JOIN districts d ON d.id = ml.district_id
     WHERE t.subscription_status IN ("trial", "active")
     ORDER BY t.name
     LIMIT 100'
)->fetchAll();
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Dukung usaha lokal</span>
        <h1>Rasa dan karya terbaik, dekat dari rumah.</h1>
        <p>Jelajahi UMKM Bandar Lampung, pesan produk pilihan, dan dukung pertumbuhan usaha di sekitar Anda.</p>
        <div class="hero-actions">
            <a class="button" href="#toko">Jelajahi toko</a>
            <?php if (!current_user()): ?><a class="button button-outline" href="index.php?page=register">Daftarkan UMKM</a><?php endif; ?>
        </div>
    </div>
    <div class="hero-note">
        <span class="note-icon">✳</span>
        <p><strong>Satu kota, banyak cerita.</strong><br>Temukan usaha lokal dari Teluk Betung hingga Rajabasa.</p>
    </div>
</section>

<section id="toko" class="section">
    <div class="section-heading">
        <div><span class="eyebrow">Pilihan lokal</span><h2>Jelajahi UMKM</h2></div>
        <span class="muted"><?= count($shops) ?> toko terdaftar</span>
    </div>
    <?php if (!$shops): ?>
        <div class="empty-state panel">
            <div class="empty-icon">⌂</div>
            <h3>Belum ada toko yang terdaftar</h3>
            <p>Jadilah UMKM pertama yang membuka toko digital di Bandar Lampung.</p>
            <a class="button" href="index.php?page=register">Daftarkan toko</a>
        </div>
    <?php else: ?>
        <div class="shop-grid">
            <?php foreach ($shops as $shop): ?>
                <article class="shop-card">
                    <div class="shop-art"><span><?= e(mb_strtoupper(mb_substr($shop['name'], 0, 1))) ?></span><i>✳</i></div>
                    <div class="shop-card-body">
                        <div class="card-kicker"><?= e($shop['district_name'] ?? 'Bandar Lampung') ?></div>
                        <h3><?= e($shop['name']) ?></h3>
                        <p><?= e($shop['subdistrict_name'] ?? 'Usaha lokal Bandar Lampung') ?> · <?= (int) $shop['product_count'] ?> produk tersedia</p>
                        <a class="text-link" href="index.php?page=shop&amp;slug=<?= urlencode($shop['slug']) ?>">Lihat toko <span>→</span></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
