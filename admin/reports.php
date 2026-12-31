<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-reports', 'Reports');
$status = $_GET['status'] ?? 'open';
if (!in_array($status, ['open', 'resolved', 'rejected', 'all'], true)) { $status = 'open'; }
$where = $status === 'all' ? '1=1' : 'r.status = ?'; $p = $status === 'all' ? [] : [$status];
[$pg, $per, $off] = paginate_params(15);
$total = (int) db_val("SELECT COUNT(*) FROM reports r WHERE $where", $p);
$rows = db_all("SELECT r.*, u.name AS reporter FROM reports r JOIN users u ON u.id = r.reporter_id WHERE $where ORDER BY r.id DESC LIMIT $per OFFSET $off", $p);
?>
<div class="page-head"><div><h1>Reports</h1><p class="sub">Reported users, jobs and content.</p></div></div>
<div class="tabbar"><?php foreach (['open' => 'Open', 'resolved' => 'Resolved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l): ?><a href="?status=<?= $k ?>"><button class="<?= $status === $k ? 'active' : '' ?>" type="button"><?= $l ?></button></a><?php endforeach; ?></div>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Target</th><th>Reason</th><th>Reporter</th><th>Filed</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r):
  $label = ucfirst($r['target_type']) . ' #' . (int) $r['target_id']; $href = null;
  if ($r['target_type'] === 'job') { $t = db_val('SELECT title FROM jobs WHERE id = ?', [$r['target_id']]); $label = 'Job: ' . ($t ?: '(deleted)'); $href = $t ? 'pages/job-details.php?id=' . (int) $r['target_id'] : null; }
  if ($r['target_type'] === 'user') { $t = db_val('SELECT name FROM users WHERE id = ?', [$r['target_id']]); $label = 'User: ' . ($t ?: '(deleted)'); $href = $t ? 'pages/freelancer-profile.php?id=' . (int) $r['target_id'] : null; } ?>
<tr><td><?= $href ? '<a href="' . e(url($href)) . '">' . e($label) . '</a>' : e($label) ?><?php if ($r['details']): ?><div class="muted"><?= e(mb_strimwidth($r['details'], 0, 120, '…')) ?></div><?php endif; ?></td>
<td><?= e($r['reason']) ?></td><td><?= e($r['reporter']) ?></td><td class="muted"><?= e(time_ago($r['created_at'])) ?></td><td><?= admin_status_badge($r['status']) ?><?php if ($r['resolution']): ?><div class="muted"><?= e($r['resolution']) ?></div><?php endif; ?></td>
<td><?php if ($r['status'] === 'open'): ?><div class="table-actions"><button class="btn btn-teal" data-report="<?= (int) $r['id'] ?>" data-type="<?= e($r['target_type']) ?>">Resolve</button><button class="btn btn-ghost" data-admin="api/admin/report.php" data-id="<?= (int) $r['id'] ?>" data-do="reject" data-confirm="Reject this report?">Reject</button></div><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:30px;">No reports here.</td></tr><?php endif; ?>
</tbody></table></div>
<?= admin_pager($total, $pg, $per) ?>
<?php admin_end(); ?>
