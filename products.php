<?php
$user = require_roles(['tenant_admin', 'staff']);
$tenantId = (int) $user['tenant_id'];
$categoryQuery = $pdo->prepare('SELECT id, name FROM categories WHERE tenant_id = ? ORDER BY name');
$categoryQuery->execute([$tenantId]);
$categoryRows = $categoryQuery->fetchAll();
$productQuery = $pdo->prepare(
    'SELECT p.id, p.category_id, p.name, p.description, p.price, p.is_available, p.image_url,
            c.name AS category_name, i.stock_quantity
     FROM products p
     JOIN inventories i ON i.product_id = p.id AND i.tenant_id = p.tenant_id
     LEFT JOIN categories c ON c.id = p.category_id AND c.tenant_id = p.tenant_id
     WHERE p.tenant_id = ? ORDER BY p.created_at DESC'
);
$productQuery->execute([$tenantId]);
$productRows = $productQuery->fetchAll();
?>
<section class="page-heading">
    <div><span class="eyebrow">Katalog toko</span><h1>Produk & stok</h1><p>Kelola menu, harga, opsi tambahan, serta jumlah stok produk.</p></div>
    <span class="heading-mark">✳</span>
</section>
<div class="manage-grid">
    <form class="panel form-panel compact-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="create_category">
        <span class="eyebrow">Katalog</span><h2>Tambah kategori</h2>
        <label>Nama kategori<input name="name" required maxlength="100" placeholder="Contoh: Minuman"></label>
        <button class="button" type="submit">Simpan kategori</button>
    </form>
    <form class="panel form-panel compact-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="create_product">
        <span class="eyebrow">Produk baru</span><h2>Tambah produk</h2>
        <label>Nama produk<input name="name" required maxlength="150"></label>
        <label>Kategori
            <select name="category_id"><option value="">Tanpa kategori</option><?php foreach ($categoryRows as $category): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select>
        </label>
        <label>Deskripsi<textarea name="description" rows="2" maxlength="2000"></textarea></label>
        <div class="field-row"><label>Harga (Rp)<input type="number" name="price" required min="0" step="100"></label><label>Stok awal<input type="number" name="stock_quantity" required min="0" value="0"></label></div>
        <label>Gambar menu (opsional)<input type="text" name="image_url" maxlength="500" placeholder="assets/products/pempek.svg atau https://..."></label>
        <p class="muted small">Gambar ilustrasi siap pakai: pempek.svg, tekwan.svg, kopi-susu.svg, matcha.svg, boba.svg, pindang.svg, seruit.svg, ayam-geprek.svg, thaitea.svg. Awali nama dengan <code>assets/products/</code>.</p>
        <div class="field-row"><label>Opsi tambahan (opsional)<input name="addon_name" maxlength="120" placeholder="Contoh: Extra topping"></label><label>Harga tambahan<input type="number" name="addon_price" min="0" step="100" value="0"></label></div>
        <button class="button" type="submit">Simpan produk</button>
    </form>
</div>
<section class="panel table-panel section">
    <div class="section-heading"><div><span class="eyebrow">Inventaris</span><h2>Daftar produk</h2></div><span class="muted"><?= count($productRows) ?> produk</span></div>
    <?php if (!$productRows): ?><div class="empty-state"><p>Belum ada produk. Tambahkan kategori dan produk pertama toko Anda.</p></div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Ketersediaan</th></tr></thead><tbody>
        <?php foreach ($productRows as $product): ?>
            <tr>
                <td>
                    <?php if ($product['image_url']): ?><img class="product-thumb" src="<?= e($product['image_url']) ?>" alt=""> <?php endif; ?><strong><?= e($product['name']) ?></strong><?php if ($product['description']): ?><small class="table-sub"><?= e($product['description']) ?></small><?php endif; ?>
                    <details class="edit-details">
                        <summary>Edit detail produk</summary>
                        <form method="post" class="edit-form">
                            <?= csrf_field() ?><input type="hidden" name="action" value="update_product"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <label>Nama<input name="name" required maxlength="150" value="<?= e($product['name']) ?>"></label>
                            <label>Kategori<select name="category_id"><option value="">Tanpa kategori</option><?php foreach ($categoryRows as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
                            <label>Deskripsi<textarea name="description" rows="2" maxlength="2000"><?= e($product['description'] ?? '') ?></textarea></label>
                            <label>Harga<input type="number" name="price" min="0" step="100" required value="<?= e($product['price']) ?>"></label>
                            <label>Gambar menu<input type="text" name="image_url" maxlength="500" value="<?= e($product['image_url'] ?? '') ?>" placeholder="assets/products/pempek.svg atau https://..."></label>
                            <label>Ketersediaan<select name="is_available"><option value="1" <?= (int) $product['is_available'] === 1 ? 'selected' : '' ?>>Tersedia</option><option value="0" <?= (int) $product['is_available'] === 0 ? 'selected' : '' ?>>Tidak tersedia</option></select></label>
                            <button class="button button-small" type="submit">Simpan perubahan</button>
                        </form>
                    </details>
                </td>
                <td><?= e($product['category_name'] ?? '—') ?></td><td><?= money($product['price']) ?></td>
                <td><form method="post" class="inline-form stock-form"><?= csrf_field() ?><input type="hidden" name="action" value="update_stock"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input class="stock-input" type="number" name="stock_quantity" min="0" value="<?= (int) $product['stock_quantity'] ?>" required><button class="button button-small" type="submit">Simpan</button></form></td>
                <td><span class="status-pill <?= (int) $product['is_available'] ? 'status-open' : 'status-closed' ?>"><?= (int) $product['is_available'] ? 'Tersedia' : 'Habis' ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
