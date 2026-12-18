<?php
$user = require_roles(['tenant_admin', 'staff']);
$tenantId = (int) $user['tenant_id'];
$totalsQuery = $pdo->prepare(
    'SELECT
        COALESCE(SUM(CASE WHEN type = "income" THEN amount ELSE 0 END), 0) AS income,
        COALESCE(SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END), 0) AS expense,
        COALESCE(SUM(CASE WHEN type = "income" THEN amount ELSE -amount END), 0) AS balance
     FROM transactions_ledger WHERE tenant_id = ?'
);
$totalsQuery->execute([$tenantId]);
$totals = $totalsQuery->fetch();
$ledgerQuery = $pdo->prepare(
    'SELECT type, amount, description, created_at FROM transactions_ledger
     WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 100'
);
$ledgerQuery->execute([$tenantId]);
$ledger = $ledgerQuery->fetchAll();
?>
<section class="page-heading">
    <div><span class="eyebrow">Buku kas UMKM</span><h1>Keuangan</h1><p>Pantau pemasukan dari penjualan dan catat pengeluaran operasional toko.</p></div>
    <span class="heading-mark">Rp</span>
</section>
<section class="stats-grid">
    <article class="stat-card"><span>Total pemasukan</span><strong><?= money($totals['income']) ?></strong><small>Dari pesanan selesai</small></article>
    <article class="stat-card stat-warm"><span>Total pengeluaran</span><strong><?= money($totals['expense']) ?></strong><small>Dicatat oleh toko</small></article>
    <article class="stat-card stat-lilac"><span>Saldo tercatat</span><strong><?= money($totals['balance']) ?></strong><small>Pemasukan dikurangi pengeluaran</small></article>
</section>
<section class="report-grid section">
    <form class="panel form-panel compact-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_expense">
        <span class="eyebrow">Pengeluaran</span><h2>Catat biaya operasional</h2>
        <label>Keterangan<input name="description" required maxlength="255" placeholder="Contoh: Pembelian bahan baku"></label>
        <label>Nominal (Rp)<input type="number" name="amount" min="1" step="1" required></label>
        <button class="button" type="submit">Simpan pengeluaran</button>
    </form>
    <div class="panel table-panel">
        <div class="section-heading"><div><span class="eyebrow">Riwayat kas</span><h2>Transaksi terbaru</h2></div></div>
        <?php if (!$ledger): ?><p class="muted">Belum ada catatan transaksi. Pemasukan otomatis dicatat setelah pesanan selesai.</p><?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Jenis</th><th>Nominal</th></tr></thead><tbody>
            <?php foreach ($ledger as $entry): ?><tr><td><?= e(date('d/m/Y H:i', strtotime($entry['created_at']))) ?></td><td><?= e($entry['description']) ?></td><td><span class="status-pill <?= $entry['type'] === 'income' ? 'status-open' : 'status-closed' ?>"><?= $entry['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></span></td><td class="<?= $entry['type'] === 'income' ? 'amount-positive' : 'amount-negative' ?>"><?= money($entry['amount']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
</section>
