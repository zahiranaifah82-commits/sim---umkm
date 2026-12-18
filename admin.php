<?php
require_roles(['super_admin']);
$tenantRows = $pdo->query(
    'SELECT t.id, t.name, t.slug, t.owner_name, t.email, t.phone, t.subscription_status,
            t.created_at, COUNT(DISTINCT o.id) AS order_count
     FROM tenants t
     LEFT JOIN orders o ON o.tenant_id = t.id
     GROUP BY t.id ORDER BY t.created_at DESC LIMIT 200'
)->fetchAll();
?>
<section class="page-heading">
    <div><span class="eyebrow">Kontrol platform</span><h1>Administrasi tenant</h1><p>Pantau status tenant dan aktivitas pesanan dalam platform.</p></div>
    <span class="heading-mark">✳</span>
</section>
<section class="panel table-panel">
    <div class="section-heading"><div><span class="eyebrow">Jaringan UMKM</span><h2>Tenant terdaftar</h2></div><span class="muted"><?= count($tenantRows) ?> ditampilkan</span></div>
    <?php if (!$tenantRows): ?><p class="muted">Belum ada tenant terdaftar.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>UMKM</th><th>Pemilik & kontak</th><th>Pesanan</th><th>Status langganan</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($tenantRows as $tenant): ?><tr>
            <td><strong><?= e($tenant['name']) ?></strong><small class="table-sub"><?= e($tenant['slug']) ?> · <?= e(date('d/m/Y', strtotime($tenant['created_at']))) ?></small></td>
            <td><?= e($tenant['owner_name']) ?><small class="table-sub"><?= e($tenant['email']) ?> · <?= e($tenant['phone']) ?></small></td>
            <td><?= (int) $tenant['order_count'] ?></td>
            <td><span class="status-pill"><?= e(ucfirst($tenant['subscription_status'])) ?></span></td>
            <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="update_tenant_status"><input type="hidden" name="tenant_id" value="<?= (int) $tenant['id'] ?>"><select name="subscription_status" aria-label="Status langganan"><?php foreach (['trial', 'active', 'suspended', 'expired'] as $status): ?><option value="<?= e($status) ?>" <?= $tenant['subscription_status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select><button class="button button-small" type="submit">Simpan</button></form></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
