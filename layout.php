<?php
$user = current_user();
$title = [
    'home' => 'Beranda',
    'login' => 'Masuk',
    'register' => 'Daftar',
    'shop' => 'Toko UMKM',
    'dashboard' => 'Dashboard',
    'products' => 'Produk & Stok',
    'orders' => 'Pesanan',
    'reports' => 'Keuangan',
    'staff' => 'Pengguna Toko',
    'admin' => 'Administrasi Platform',
][$page] ?? 'SIM UMKM';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · SIM UMKM Bandar Lampung</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">U</span><span>UMKM <span class="brand-light">Kota</span></span></a>
    <nav>
        <a href="index.php">Jelajahi</a>
        <?php if ($user): ?>
            <a href="index.php?page=dashboard">Dashboard</a>
            <?php if (in_array($user['role'], ['tenant_admin', 'staff'], true)): ?>
                <a href="index.php?page=products">Produk</a>
                <a href="index.php?page=orders">Pesanan</a>
                <a href="index.php?page=reports">Keuangan</a>
            <?php elseif ($user['role'] === 'courier'): ?>
                <a href="index.php?page=orders">Pengantaran</a>
            <?php elseif ($user['role'] === 'customer'): ?>
                <a href="index.php?page=orders">Pesanan saya</a>
            <?php elseif ($user['role'] === 'super_admin'): ?>
                <a href="index.php?page=admin">Platform</a>
            <?php endif; ?>
            <span class="nav-user"><?= e($user['name']) ?></span>
            <form method="post" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="logout">
                <button class="button button-quiet" type="submit">Keluar</button>
            </form>
        <?php else: ?>
            <a href="index.php?page=login">Masuk</a>
            <a class="button button-small" href="index.php?page=register">Gabung UMKM</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php if ($message = flash('success')): ?><div class="notice success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="notice error"><?= e($message) ?></div><?php endif; ?>
    <?php require $view; ?>
</main>
<footer class="footer">
    <span>SIM UMKM Bandar Lampung</span>
    <span>Platform katalog dan pemesanan untuk UMKM lokal.</span>
</footer>
</body>
</html>
