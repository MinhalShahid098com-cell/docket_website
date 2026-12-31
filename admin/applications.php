<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-applications', 'Applications');
$status = $_GET['status'] ?? ''; $q = clean_str($_GET['q'] ?? '', 80);
$where = ['1=1']; $p = [];
if (in_array($status, ['pending', 'shortlisted', 'rejected', 'accepted', 'withdrawn'], true)) { $where[] = 'a.status = ?'; $p[] = $status; }
if ($q !== '') { $where[] = '(j.title LIKE ? OR f.name LIKE ?)'; $p[] = admin_like($q); $p[] = admin_like($q); }
[$pg, $per, $off] = paginate_params(15);
$base = 'FROM job_applications a JOIN jobs j ON j.id = a.job_id JOIN users f ON f.id = a.freelancer_id JOIN users c ON c.id = j.client_id WHERE ' . implode(' AND ', $where);
$total = (int) db_val("SELECT COUNT(*) $base", $p);
$rows = db_all("SELECT a.*, j.title, f.name AS freelancer, c.name AS client $base ORDER BY a.id DESC LIMIT $per OFFSET $off", $p);
?>
<div class="page-head"><div><h1>Applications</h1><p class="sub"><?= number_format($total) ?> total</p></div></div>
<form class="admin-toolbar" method="get"><input type="search" name="q" placeholder="Search job or freelancer" value="<?= e($q) ?>">
  <select name="status"><option value="">All statuses</option><?php foreach (['pending', 'shortlisted', 'accepted', 'rejected', 'withdrawn'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <button class="btn btn-primary btn-sm" type="submit">Filter</button></form>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Job</th><th>Freelancer</th><th>Client</th><th>Price</th><th>Status</th><th>Sent</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td><a href="<?= e(url('pages/job-details.php?id=' . $a['job_id'])) ?>"><?= e($a['title']) ?></a></td><td><a href="<?= e(url('pages/freelancer-profile.php?id=' . $a['freelancer_id'])) ?>"><?= e($a['freelancer']) ?></a></td><td><?= e($a['client']) ?></td><td><?= e(fmt_money($a['proposed_rate'])) ?></td><td><?= admin_status_badge($a['status']) ?></td><td class="muted"><?= e(time_ago($a['created_at'])) ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:30px;">No applications.</td></tr><?php endif; ?>
</tbody></table></div>
<?= admin_pager($total, $pg, $per) ?>
<?php admin_end(); ?>
