<?php
$user = require_roles(['tenant_admin']);
$tenantId = (int) $user['tenant_id'];
$staffQuery = $pdo->prepare(
    'SELECT name, email, role, status, created_at FROM users
     WHERE tenant_id = ? AND role IN ("tenant_admin", "staff", "courier")
     ORDER BY FIELD(role, "tenant_admin", "staff", "courier"), name'
);
$staffQuery->execute([$tenantId]);
$staffRows = $staffQuery->fetchAll();
?>
<section class="page-heading">
    <div><span class="eyebrow">Akses tim</span><h1>Pengguna toko</h1><p>Buat akun staf untuk membantu mengelola pesanan atau kurir untuk pengantaran.</p></div>
    <span class="heading-mark">♙</span>
</section>
<div class="manage-grid">
    <form class="panel form-panel compact-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="create_user">
        <span class="eyebrow">Tim baru</span><h2>Tambah akun</h2>
        <label>Nama lengkap<input name="name" required maxlength="150"></label>
        <label>Email<input type="email" name="email" required maxlength="190"></label>
        <label>Kata sandi sementara<input type="password" name="password" required minlength="8"></label>
        <label>Peran<select name="role" required><option value="staff">Staf toko</option><option value="courier">Kurir</option></select></label>
        <button class="button" type="submit">Buat akun</button>
    </form>
    <section class="panel table-panel">
        <span class="eyebrow">Daftar tim</span><h2>Akun aktif</h2>
        <div class="table-wrap"><table><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($staffRows as $member): ?><tr><td><?= e($member['name']) ?></td><td><?= e($member['email']) ?></td><td><?= e(role_label($member['role'])) ?></td><td><?= e($member['status'] === 'active' ? 'Aktif' : 'Nonaktif') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
