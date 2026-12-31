<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-disputes', 'Disputes');
$rows = db_all("SELECT d.*, j.title, o.name AS opener, cl.name AS client, fr.name AS freelancer, c.total_amount FROM disputes d JOIN contracts c ON c.id = d.contract_id JOIN jobs j ON j.id = c.job_id
  JOIN users o ON o.id = d.opened_by JOIN users cl ON cl.id = c.client_id JOIN users fr ON fr.id = c.freelancer_id ORDER BY d.status = 'resolved', d.id DESC LIMIT 100");
?>
<div class="page-head"><div><h1>Disputes</h1><p class="sub">Review and resolve contract disputes.</p></div></div>
<?php if (!$rows): ?><div class="card"><p class="fine-print" style="text-align:center;padding:20px;">No disputes have been opened.</p></div><?php endif; ?>
<?php foreach ($rows as $d): $id = (int) $d['id']; ?>
<div class="card" style="margin-bottom:14px;"><div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;"><div><b>#<?= $id ?> — <?= e($d['title']) ?></b><div class="muted"><?= e($d['client']) ?> ↔ <?= e($d['freelancer']) ?> · <?= e(fmt_money($d['total_amount'])) ?> · opened by <?= e($d['opener']) ?> <?= e(time_ago($d['created_at'])) ?></div></div><?= admin_status_badge($d['status']) ?></div>
<p style="margin-top:10px;white-space:pre-wrap;font-size:14px;color:var(--ink-soft);"><?= e($d['reason']) ?></p>
<?php if ($d['resolution']): ?><div class="alert alert-success" style="margin-top:10px;"><span>✓</span><span><?= e($d['resolution']) ?></span></div><?php endif; ?>
<?php if ($d['status'] !== 'resolved'): ?><div class="table-actions" style="margin-top:12px;">
  <button class="btn btn-outline" data-admin="api/admin/dispute.php" data-id="<?= $id ?>" data-do="status" data-extra='{"value":"under_review"}'>Mark under review</button>
  <button class="btn btn-ghost" data-admin="api/admin/dispute.php" data-id="<?= $id ?>" data-do="status" data-extra='{"value":"waiting"}'>Waiting for response</button>
  <button class="btn btn-teal" data-dispute="<?= $id ?>">Resolve…</button>
  <a class="btn btn-ghost" href="<?= e(url('pages/dispute-details.php?id=' . $id)) ?>">Details</a></div><?php endif; ?></div>
<?php endforeach; ?>
<?php admin_end(); ?>
