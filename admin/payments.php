<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-payments', 'Payments');
$sum = fn(string $t, string $col = 'gross') => (float) db_val("SELECT COALESCE(SUM($col),0) FROM transactions WHERE type = ?", [$t]);
$held = (float) db_val("SELECT COALESCE(SUM(amount),0) FROM contract_milestones WHERE status IN ('funded','in_progress','submitted','revision_requested','approved')");
[$pg, $per, $off] = paginate_params(20);
$total = (int) db_val('SELECT COUNT(*) FROM transactions');
$rows = db_all("SELECT t.*, u.name, c.job_id, j.title FROM transactions t JOIN users u ON u.id = t.user_id LEFT JOIN contracts c ON c.id = t.contract_id LEFT JOIN jobs j ON j.id = c.job_id ORDER BY t.id DESC LIMIT $per OFFSET $off");
?>
<div class="page-head"><div><h1>Payments</h1><p class="sub">Escrow ledger. Payments are simulated — connect a processor before taking real money.</p></div></div>
<div class="admin-grid-stats">
  <div class="stat-card"><div class="sc-label">Held in escrow</div><div class="sc-value" data-nocount><?= e(fmt_money($held)) ?></div></div>
  <div class="stat-card"><div class="sc-label">Released (gross)</div><div class="sc-value" data-nocount><?= e(fmt_money($sum('release'))) ?></div></div>
  <div class="stat-card"><div class="sc-label">Platform fees</div><div class="sc-value" data-nocount><?= e(fmt_money($sum('release', 'fee'))) ?></div></div>
  <div class="stat-card"><div class="sc-label">Withdrawn</div><div class="sc-value" data-nocount><?= e(fmt_money($sum('withdrawal'))) ?></div></div>
  <div class="stat-card"><div class="sc-label">Refunded</div><div class="sc-value" data-nocount><?= e(fmt_money($sum('refund'))) ?></div></div>
</div>
<div class="card" style="margin-top:20px;"><h3 style="font-size:16px;margin-bottom:12px;">Transactions</h3><div class="table-wrap"><table class="dtable"><thead><tr><th>Date</th><th>Type</th><th>User</th><th>Job</th><th>Gross</th><th>Fee</th><th>Net</th></tr></thead><tbody>
<?php foreach ($rows as $t): ?><tr><td class="muted"><?= e(gmdate('M j, Y', strtotime($t['created_at'] . ' UTC'))) ?></td><td><?= e(ucfirst(str_replace('_', ' ', $t['type']))) ?></td><td><?= e($t['name']) ?></td><td><?= e($t['title'] ?? '—') ?></td><td><?= e(fmt_money($t['gross'])) ?></td><td><?= e(fmt_money($t['fee'])) ?></td><td><b><?= e(fmt_money($t['net'])) ?></b></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="muted" style="text-align:center;padding:30px;">No transactions yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?= admin_pager($total, $pg, $per) ?>
<?php admin_end(); ?>
