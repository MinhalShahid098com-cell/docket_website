<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-jobs', 'Jobs');
$q = clean_str($_GET['q'] ?? '', 80); $status = $_GET['status'] ?? ''; $flag = isset($_GET['flagged']);
$where = ["j.status <> 'draft'"]; $p = [];
if ($q !== '') { $where[] = '(j.title LIKE ? OR u.name LIKE ?)'; $p[] = admin_like($q); $p[] = admin_like($q); }
if (in_array($status, ['pending', 'open', 'in_progress', 'completed', 'closed', 'removed'], true)) { $where[] = 'j.status = ?'; $p[] = $status; }
if ($flag) { $where[] = 'j.is_flagged = 1'; }
[$pg, $per, $off] = paginate_params(15);
$total = (int) db_val('SELECT COUNT(*) FROM jobs j JOIN users u ON u.id = j.client_id WHERE ' . implode(' AND ', $where), $p);
$rows = db_all('SELECT j.*, u.name AS client, (SELECT COUNT(*) FROM job_applications a WHERE a.job_id = j.id) AS apps FROM jobs j JOIN users u ON u.id = j.client_id WHERE ' . implode(' AND ', $where) . " ORDER BY j.id DESC LIMIT $per OFFSET $off", $p);
?>
<div class="page-head"><div><h1>Jobs</h1><p class="sub"><?= number_format($total) ?> job<?= $total === 1 ? '' : 's' ?></p></div></div>
<form class="admin-toolbar" method="get">
  <input type="search" name="q" placeholder="Search title or client" value="<?= e($q) ?>">
  <select name="status"><option value="">All statuses</option><?php foreach (['pending', 'open', 'in_progress', 'completed', 'closed', 'removed'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst(str_replace('_', ' ', $s))) ?></option><?php endforeach; ?></select>
  <label class="checkbox-row"><input type="checkbox" name="flagged" <?= $flag ? 'checked' : '' ?>> Flagged only</label>
  <button class="btn btn-primary btn-sm" type="submit">Filter</button>
</form>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Job</th><th>Client</th><th>Budget</th><th>Proposals</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $j): $id = (int) $j['id']; ?>
<tr><td><a href="<?= e(url('pages/job-details.php?id=' . $id)) ?>"><b><?= e($j['title']) ?></b></a> <?= $j['is_flagged'] ? '<span class="pill-flag">Flagged</span>' : '' ?><div class="muted"><?= e(time_ago($j['created_at'])) ?></div></td>
<td><?= e($j['client']) ?></td><td><?= e(fmt_money($j['budget_max'])) ?><?= $j['budget_type'] === 'hourly' ? '/hr' : '' ?></td><td><?= (int) $j['apps'] ?></td><td><?= admin_status_badge($j['status']) ?></td>
<td><div class="table-actions">
  <?php if ($j['status'] === 'pending'): ?><button class="btn btn-teal" data-admin="api/admin/job.php" data-id="<?= $id ?>" data-do="approve">Approve</button><?php endif; ?>
  <?php if (in_array($j['status'], ['open', 'pending'], true)): ?><button class="btn btn-outline" data-admin="api/admin/job.php" data-id="<?= $id ?>" data-do="close" data-confirm="Close this job to new proposals?">Close</button><?php endif; ?>
  <button class="btn btn-ghost" data-admin="api/admin/job.php" data-id="<?= $id ?>" data-do="flag"><?= $j['is_flagged'] ? 'Unflag' : 'Flag' ?></button>
  <?php if ($j['status'] === 'removed'): ?><button class="btn btn-outline" data-admin="api/admin/job.php" data-id="<?= $id ?>" data-do="restore">Restore</button>
  <?php else: ?><button class="btn btn-danger" data-admin="api/admin/job.php" data-id="<?= $id ?>" data-do="remove" data-confirm="Remove this job from the marketplace?" data-danger="1">Remove</button><?php endif; ?>
</div></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:30px;">No jobs match.</td></tr><?php endif; ?>
</tbody></table></div>
<?= admin_pager($total, $pg, $per) ?>
<?php admin_end(); ?>
