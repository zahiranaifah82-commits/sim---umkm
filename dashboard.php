<?php
$user = require_login();
?>
<section class="page-heading">
    <div><span class="eyebrow"><?= e(role_label($user['role'])) ?></span><h1>Halo, <?= e($user['name']) ?>.</h1><p>Ringkasan aktivitas akun Anda di SIM UMKM Bandar Lampung.</p></div>
</section>
<?php if (in_array($user['role'], ['tenant_admin', 'staff'], true)): ?>
    <?php
    $tenantId = (int) $user['tenant_id'];
    $statsQuery = $pdo->prepare(
        'SELECT COUNT(*) AS order_count,
                SUM(order_status = "pending") AS pending_count,
                SUM(order_status = "completed") AS completed_count,
                COALESCE(SUM(CASE WHEN order_status = "completed" THEN subtotal_price ELSE 0 END), 0) AS sales
         FROM orders WHERE tenant_id = ? AND created_at >= CURDATE()'
    );
    $statsQuery->execute([$tenantId]);
    $stats = $statsQuery->fetch();
    $productQuery = $pdo->prepare(
        'SELECT COUNT(*) AS products, COALESCE(SUM(i.stock_quantity), 0) AS stock
         FROM products p JOIN inventories i ON i.product_id = p.id AND i.tenant_id = p.tenant_id
         WHERE p.tenant_id = ?'
    );
    $productQuery->execute([$tenantId]);
    $productStats = $productQuery->fetch();
    ?>
    <section class="stats-grid">
        <article class="stat-card"><span>Pesanan hari ini</span><strong><?= (int) $stats['order_count'] ?></strong><small>Semua status</small></article>
        <article class="stat-card stat-warm"><span>Perlu ditangani</span><strong><?= (int) $stats['pending_count'] ?></strong><small>Menunggu konfirmasi</small></article>
        <article class="stat-card stat-lilac"><span>Penjualan hari ini</span><strong><?= money($stats['sales']) ?></strong><small>Pesanan selesai</small></article>
        <article class="stat-card stat-cream"><span>Katalog</span><strong><?= (int) $productStats['products'] ?></strong><small><?= (int) $productStats['stock'] ?> stok tersedia</small></article>
    </section>
    <section class="quick-grid">
        <a class="quick-card" href="index.php?page=orders"><span class="quick-icon">↗</span><div><h3>Kelola pesanan</h3><p>Perbarui status memasak dan pengantaran.</p></div><b>→</b></a>
        <a class="quick-card" href="index.php?page=products"><span class="quick-icon icon-lilac">✳</span><div><h3>Produk & stok</h3><p>Atur katalog menu dan ketersediaan.</p></div><b>→</b></a>
        <a class="quick-card" href="index.php?page=reports"><span class="quick-icon icon-green">Rp</span><div><h3>Keuangan</h3><p>Lihat pemasukan dan catat pengeluaran.</p></div><b>→</b></a>
        <?php if ($user['role'] === 'tenant_admin'): ?><a class="quick-card" href="index.php?page=staff"><span class="quick-icon icon-peach">♙</span><div><h3>Pengguna toko</h3><p>Tambah akun staf dan kurir.</p></div><b>→</b></a><?php endif; ?>
    </section>
<?php elseif ($user['role'] === 'customer'): ?>
    <?php
    $orderCount = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE customer_id = ?');
    $orderCount->execute([(int) $user['id']]);
    $recent = $pdo->prepare(
        'SELECT o.invoice_number, o.order_status, o.total_price, o.created_at, t.name AS tenant_name
         FROM orders o JOIN tenants t ON t.id = o.tenant_id
         WHERE o.customer_id = ? ORDER BY o.created_at DESC LIMIT 5'
    );
    $recent->execute([(int) $user['id']]);
    ?>
    <div class="customer-dashboard panel">
        <div><span class="eyebrow">Aktivitas pesanan</span><h2><?= (int) $orderCount->fetchColumn() ?> pesanan Anda</h2><p>Pesanan terbaru akan tampil di sini untuk memudahkan Anda memantau prosesnya.</p><a class="button" href="index.php?page=orders">Lihat pesanan saya</a></div>
        <span class="dashboard-decoration">✳</span>
    </div>
    <div class="panel table-panel">
        <h2>Pesanan terbaru</h2>
        <?php $recentOrders = $recent->fetchAll(); ?>
        <?php if (!$recentOrders): ?><p class="muted">Belum ada pesanan. Temukan toko lokal di <a href="index.php">halaman jelajahi</a>.</p><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Faktur</th><th>Toko</th><th>Status</th><th>Total</th></tr></thead><tbody>
                <?php foreach ($recentOrders as $row): ?><tr><td><?= e($row['invoice_number']) ?></td><td><?= e($row['tenant_name']) ?></td><td><span class="status-pill"><?= e(order_status_label($row['order_status'])) ?></span></td><td><?= money($row['total_price']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
<?php elseif ($user['role'] === 'courier'): ?>
    <div class="customer-dashboard panel">
        <div><span class="eyebrow">Tugas kurir</span><h2>Siap mengantar pesanan?</h2><p>Lihat pesanan siap diambil dan pesanan yang sedang Anda antar.</p><a class="button" href="index.php?page=orders">Buka daftar pengantaran</a></div>
        <span class="dashboard-decoration">⌁</span>
    </div>
<?php elseif ($user['role'] === 'super_admin'): ?>
    <div class="customer-dashboard panel">
        <div><span class="eyebrow">Administrasi platform</span><h2>Kelola jaringan UMKM</h2><p>Pantau tenant, status langganan, dan aktivitas platform secara terpusat.</p><a class="button" href="index.php?page=admin">Buka administrasi</a></div>
        <span class="dashboard-decoration">✳</span>
    </div>
<?php endif; ?>
