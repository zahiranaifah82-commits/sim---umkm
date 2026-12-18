<?php
$user = require_login();
$role = $user['role'];
$orders = [];
if ($role === 'customer') {
    $statement = $pdo->prepare(
        'SELECT o.*, t.name AS tenant_name, p.payment_method, p.payment_status
         FROM orders o JOIN tenants t ON t.id = o.tenant_id
         LEFT JOIN payments p ON p.order_id = o.id AND p.tenant_id = o.tenant_id
         WHERE o.customer_id = ? ORDER BY o.created_at DESC LIMIT 100'
    );
    $statement->execute([(int) $user['id']]);
    $orders = $statement->fetchAll();
} elseif ($role === 'courier') {
    if (empty($user['tenant_id'])) {
        throw new DomainException('Akun kurir belum terhubung ke tenant. Minta admin toko mengatur akun Anda.');
    }
    $statement = $pdo->prepare(
        'SELECT o.*, t.name AS tenant_name, u.name AS customer_name, p.payment_method, p.payment_status
         FROM orders o JOIN tenants t ON t.id = o.tenant_id
         JOIN users u ON u.id = o.customer_id
         LEFT JOIN payments p ON p.order_id = o.id AND p.tenant_id = o.tenant_id
         WHERE o.tenant_id = ? AND (o.courier_id = ? OR (o.courier_id IS NULL AND o.order_status = "ready_for_pickup"))
         ORDER BY o.created_at DESC LIMIT 100'
    );
    $statement->execute([(int) $user['tenant_id'], (int) $user['id']]);
    $orders = $statement->fetchAll();
} elseif ($role === 'super_admin') {
    $orders = $pdo->query(
        'SELECT o.*, t.name AS tenant_name, u.name AS customer_name, p.payment_method, p.payment_status
         FROM orders o JOIN tenants t ON t.id = o.tenant_id
         JOIN users u ON u.id = o.customer_id
         LEFT JOIN payments p ON p.order_id = o.id AND p.tenant_id = o.tenant_id
         ORDER BY o.created_at DESC LIMIT 100'
    )->fetchAll();
} elseif (in_array($role, ['tenant_admin', 'staff'], true)) {
    $statement = $pdo->prepare(
        'SELECT o.*, t.name AS tenant_name, u.name AS customer_name,
                p.payment_method, p.payment_status, courier.name AS courier_name
         FROM orders o JOIN tenants t ON t.id = o.tenant_id
         JOIN users u ON u.id = o.customer_id
         LEFT JOIN users courier ON courier.id = o.courier_id AND courier.tenant_id = o.tenant_id
         LEFT JOIN payments p ON p.order_id = o.id AND p.tenant_id = o.tenant_id
         WHERE o.tenant_id = ? ORDER BY o.created_at DESC LIMIT 100'
    );
    $statement->execute([(int) $user['tenant_id']]);
    $orders = $statement->fetchAll();
} else {
    throw new DomainException('Peran akun tidak dapat membuka daftar pesanan.');
}

$couriers = [];
if (in_array($role, ['tenant_admin', 'staff'], true)) {
    $courierQuery = $pdo->prepare(
        'SELECT id, name FROM users WHERE tenant_id = ? AND role = "courier" AND status = "active" ORDER BY name'
    );
    $courierQuery->execute([(int) $user['tenant_id']]);
    $couriers = $courierQuery->fetchAll();
}
$transitions = [
    'pending' => ['confirmed', 'cancelled'],
    'confirmed' => ['cooking', 'cancelled'],
    'cooking' => ['ready_for_pickup', 'cancelled'],
    'ready_for_pickup' => ['on_delivery', 'cancelled'],
    'on_delivery' => ['completed'],
];
?>
<section class="page-heading">
    <div><span class="eyebrow"><?= $role === 'customer' ? 'Riwayat transaksi' : 'Order management' ?></span><h1><?= $role === 'courier' ? 'Tugas pengantaran' : ($role === 'customer' ? 'Pesanan saya' : 'Kelola pesanan') ?></h1><p><?= $role === 'customer' ? 'Pantau konfirmasi dan proses pengantaran pesanan Anda.' : 'Perbarui alur pesanan dari konfirmasi hingga selesai.' ?></p></div>
    <span class="heading-mark">↗</span>
</section>
<?php if (!$orders): ?>
    <div class="panel empty-state"><div class="empty-icon">⌁</div><h3>Belum ada pesanan</h3><p>Pesanan akan tampil di sini setelah pelanggan membuat transaksi.</p><a class="button button-outline" href="index.php">Jelajahi toko</a></div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $order): ?>
            <?php
            $itemQuery = $pdo->prepare(
                'SELECT oi.quantity, oi.unit_price, oi.notes, p.name,
                        GROUP_CONCAT(CONCAT(oia.addon_name, " (+", oia.additional_price, ")") SEPARATOR ", ") AS addons,
                        COALESCE(SUM(oia.additional_price), 0) AS addon_total
                 FROM order_items oi JOIN products p ON p.id = oi.product_id AND p.tenant_id = oi.tenant_id
                 LEFT JOIN order_item_addons oia ON oia.order_item_id = oi.id AND oia.tenant_id = oi.tenant_id
                 WHERE oi.order_id = ? AND oi.tenant_id = ?
                 GROUP BY oi.id ORDER BY oi.id'
            );
            $itemQuery->execute([(int) $order['id'], (int) $order['tenant_id']]);
            $items = $itemQuery->fetchAll();
            $nextStatuses = $transitions[$order['order_status']] ?? [];
            if ($role === 'courier') {
                $isAssignedCourier = (int) ($order['courier_id'] ?? 0) === (int) $user['id'];
                $nextStatuses = $isAssignedCourier
                    ? ($order['order_status'] === 'ready_for_pickup'
                        ? ['on_delivery']
                        : ($order['order_status'] === 'on_delivery' ? ['completed'] : []))
                    : [];
            } elseif ($role === 'customer') {
                $nextStatuses = $order['order_status'] === 'pending' ? ['cancelled'] : [];
            } elseif (!in_array($role, ['tenant_admin', 'staff'], true)) {
                $nextStatuses = [];
            }
            ?>
            <article class="order-card panel">
                <div class="order-top">
                    <div><span class="card-kicker"><?= e($order['tenant_name']) ?> · <?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></span><h2><?= e($order['invoice_number']) ?></h2><?php if (!empty($order['customer_name'])): ?><p class="muted">Pelanggan: <?= e($order['customer_name']) ?></p><?php endif; ?></div>
                    <span class="status-pill"><?= e(order_status_label($order['order_status'])) ?></span>
                </div>
                <div class="order-content">
                    <div>
                        <h3>Rincian produk</h3>
                        <ul class="order-items"><?php foreach ($items as $item): ?><li><span><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?><?php if ($item['addons']): ?><small class="table-sub"><?= e($item['addons']) ?></small><?php endif; ?></span><strong><?= money(((float) $item['unit_price'] + (float) $item['addon_total']) * (int) $item['quantity']) ?></strong></li><?php endforeach; ?></ul>
                    </div>
                    <div class="order-address"><h3>Alamat pengantaran</h3><p><?= e($order['delivery_address']) ?></p><small><?= e($order['delivery_latitude']) ?>, <?= e($order['delivery_longitude']) ?></small><?php if (!empty($order['courier_name'])): ?><p>Kurir: <?= e($order['courier_name']) ?></p><?php endif; ?></div>
                </div>
                <div class="order-bottom">
                    <div><span class="muted">Subtotal <?= money($order['subtotal_price']) ?> · Ongkir <?= money($order['delivery_fee']) ?></span><strong class="order-total"><?= money($order['total_price']) ?></strong>
                        <span class="muted"><?= e(payment_method_label($order['payment_method'] ?? '')) ?> · <?= e(payment_status_label($order['payment_status'] ?? 'pending')) ?></span>
                    </div>
                    <div class="order-actions">
                        <?php if ($nextStatuses): ?>
                            <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="update_order"><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><select name="order_status" aria-label="Status pesanan"><?php foreach ($nextStatuses as $status): ?><option value="<?= e($status) ?>"><?= e(order_status_label($status)) ?></option><?php endforeach; ?></select><button class="button button-small" type="submit"><?= $role === 'customer' ? 'Batalkan' : 'Perbarui' ?></button></form>
                        <?php endif; ?>
                        <?php if ($role === 'courier' && $order['order_status'] === 'ready_for_pickup' && empty($order['courier_id'])): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="claim_order"><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><button class="button button-small" type="submit">Ambil tugas</button></form>
                        <?php endif; ?>
                        <?php if (in_array($role, ['tenant_admin', 'staff'], true) && $order['order_status'] === 'ready_for_pickup' && $couriers): ?>
                            <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="assign_courier"><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><select name="courier_id" aria-label="Pilih kurir"><?php foreach ($couriers as $courier): ?><option value="<?= (int) $courier['id'] ?>"><?= e($courier['name']) ?></option><?php endforeach; ?></select><button class="button button-outline button-small" type="submit">Tugaskan</button></form>
                        <?php endif; ?>
                        <?php if (in_array($role, ['tenant_admin', 'staff'], true) && ($order['payment_status'] ?? '') === 'pending' && $order['order_status'] !== 'cancelled'): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="mark_payment_paid"><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><button class="button button-outline button-small" type="submit">Tandai lunas</button></form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($role === 'customer' && ($order['payment_status'] ?? '') === 'pending' && $order['order_status'] !== 'cancelled'): ?>
                    <?php $instructions = payment_instructions((string) ($order['payment_method'] ?? '')); ?>
                    <?php if ($instructions): ?>
                        <div class="payment-instructions order-payment-instructions">
                            <strong>Instruksi pembayaran: <?= e($instructions['title']) ?></strong>
                            <?php if (!empty($instructions['note'])): ?><p><?= e($instructions['note']) ?></p><?php endif; ?>
                            <?php if (!empty($instructions['account'])): ?><p>Nomor: <strong><?= e($instructions['account']) ?></strong><br>Atas nama: <?= e($instructions['owner']) ?></p><?php endif; ?>
                            <?php foreach ($instructions['accounts'] ?? [] as $account): ?>
                                <p><strong><?= e($account['bank']) ?></strong><br>Nomor: <strong><?= e($account['account']) ?></strong><br>Atas nama: <?= e($account['owner']) ?></p>
                            <?php endforeach; ?>
                            <p class="muted small">Pembayaran dikonfirmasi manual oleh toko. Pastikan nama penerima sesuai sebelum transfer.</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
