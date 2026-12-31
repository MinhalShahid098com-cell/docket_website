<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-agencies', 'Agencies');
$rows = db_all("SELECT a.*, o.name AS owner, (SELECT COUNT(*) FROM agency_members m WHERE m.agency_id = a.id AND m.status = 'active') AS members,
    (SELECT COUNT(*) FROM contracts c WHERE c.agency_id = a.id AND c.status = 'active') AS active_contracts,
    (SELECT COALESCE(SUM(t.gross),0) FROM transactions t JOIN contracts c ON c.id = t.contract_id WHERE c.agency_id = a.id AND t.type = 'release') AS billed
    FROM agencies a JOIN users o ON o.id = a.owner_id ORDER BY a.id DESC");
?>
<div class="page-head"><div><h1>Agencies</h1><p class="sub">Freelancer teams that can apply to jobs together.</p></div></div>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Agency</th><th>Owner</th><th>Members</th><th>Active contracts</th><th>Billed</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><a href="<?= e(url('agency.php?id=' . $a['id'])) ?>"><b><?= e($a['name']) ?></b></a><div class="muted"><?= e((string) $a['tagline']) ?></div></td><td><?= e($a['owner']) ?></td><td><?= (int) $a['members'] ?></td><td><?= (int) $a['active_contracts'] ?></td><td><?= e(fmt_money($a['billed'])) ?></td><td><?= admin_status_badge($a['status']) ?></td>
<td><button class="btn btn-ghost btn-sm" data-admin="api/admin/agency.php" data-id="<?= (int) $a['id'] ?>" data-do="toggle" <?= $a['status'] === 'active' ? 'data-confirm="Suspend this agency? It will not be able to apply to jobs."' : '' ?>><?= $a['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="muted" style="text-align:center;padding:30px;">No agencies yet.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_end(); ?>
