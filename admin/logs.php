<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-logs', 'Activity log');
[$pg, $per, $off] = paginate_params(25);
$total = (int) db_val('SELECT COUNT(*) FROM admin_logs');
$rows = db_all("SELECT l.*, u.name FROM admin_logs l LEFT JOIN users u ON u.id = l.admin_id ORDER BY l.id DESC LIMIT $per OFFSET $off");
?>
<div class="page-head"><div><h1>Activity log</h1><p class="sub">Every important admin action is recorded here.</p></div></div>
<div class="table-wrap"><table class="dtable"><thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $l): ?><tr><td class="muted"><?= e(gmdate('M j, Y H:i', strtotime($l['created_at'] . ' UTC'))) ?></td><td><?= e($l['name'] ?? 'system') ?></td><td><code><?= e($l['action']) ?></code></td><td><?= e(trim(($l['target_type'] ?? '') . ' ' . ($l['target_id'] ? '#' . $l['target_id'] : ''))) ?></td><td class="muted"><?= e($l['details']) ?></td><td class="muted"><?= e($l['ip']) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:30px;">No activity yet.</td></tr><?php endif; ?></tbody></table></div>
<?= admin_pager($total, $pg, $per) ?>
<?php admin_end(); ?>
