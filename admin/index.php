<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-index', 'Admin overview');
$c = fn(string $sql) => (int) db_val($sql);
$stats = [
  ['Total users', $c("SELECT COUNT(*) FROM users WHERE role <> 'admin'"), 'admin/users.php'],
  ['Freelancers', $c("SELECT COUNT(*) FROM users WHERE role = 'freelancer'"), 'admin/users.php?role=freelancer'],
  ['Clients', $c("SELECT COUNT(*) FROM users WHERE role = 'client'"), 'admin/users.php?role=client'],
  ['Jobs', $c("SELECT COUNT(*) FROM jobs WHERE status <> 'draft'"), 'admin/jobs.php'],
  ['Open jobs', $c("SELECT COUNT(*) FROM jobs WHERE status = 'open'"), 'admin/jobs.php?status=open'],
  ['Applications', $c("SELECT COUNT(*) FROM job_applications"), 'admin/applications.php'],
  ['Contracts', $c("SELECT COUNT(*) FROM contracts"), 'admin/payments.php'],
  ['Open reports', $c("SELECT COUNT(*) FROM reports WHERE status = 'open'"), 'admin/reports.php'],
  ['Open disputes', $c("SELECT COUNT(*) FROM disputes WHERE status <> 'resolved'"), 'admin/disputes.php'],
  ['Pending approval', $c("SELECT COUNT(*) FROM jobs WHERE status = 'pending'"), 'admin/jobs.php?status=pending'],
  ['Agencies', $c("SELECT COUNT(*) FROM agencies"), 'admin/agencies.php'],
  ['Skill tests passed', $c("SELECT COUNT(*) FROM skill_test_attempts WHERE passed = 1"), 'admin/tests.php'],
  ['Timesheets awaiting approval', $c("SELECT COUNT(*) FROM timesheets WHERE status = 'submitted'"), 'admin/payments.php'],
];
$volume = (float) db_val("SELECT COALESCE(SUM(gross),0) FROM transactions WHERE type = 'release'");
$fees   = (float) db_val("SELECT COALESCE(SUM(fee),0) FROM transactions WHERE type = 'release'");
$users = db_all("SELECT id, name, email, role, status, created_at FROM users WHERE role <> 'admin' ORDER BY id DESC LIMIT 6");
$jobs  = db_all("SELECT j.id, j.title, j.status, j.created_at, u.name AS client FROM jobs j JOIN users u ON u.id = j.client_id ORDER BY j.id DESC LIMIT 6");
$reports = db_all("SELECT r.*, u.name AS reporter FROM reports r JOIN users u ON u.id = r.reporter_id WHERE r.status = 'open' ORDER BY r.id DESC LIMIT 5");
?>
<div class="page-head"><div><h1>Admin overview</h1><p class="sub">Platform health at a glance.</p></div></div>
<div class="admin-grid-stats">
<?php foreach ($stats as [$l, $v, $href]): ?>
  <a class="stat-card" href="<?= e(url($href)) ?>"><div class="sc-label"><?= e($l) ?></div><div class="sc-value" data-nocount><?= number_format($v) ?></div></a>
<?php endforeach; ?>
  <div class="stat-card"><div class="sc-label">Released volume</div><div class="sc-value" data-nocount><?= e(fmt_money($volume)) ?></div></div>
  <div class="stat-card"><div class="sc-label">Platform fees</div><div class="sc-value" data-nocount><?= e(fmt_money($fees)) ?></div></div>
</div>
<div class="two-col" style="margin-top:22px;"><div>
  <div class="card"><h3 style="font-size:16px;margin-bottom:12px;">Newest users</h3><div class="table-wrap"><table class="dtable"><thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead><tbody>
  <?php foreach ($users as $u): ?><tr><td><a href="<?= e(url('pages/freelancer-profile.php?id=' . $u['id'])) ?>"><?= e($u['name']) ?></a><div class="muted"><?= e($u['email']) ?></div></td><td><?= e(ucfirst($u['role'])) ?></td><td><?= admin_status_badge($u['status']) ?></td><td><?= e(time_ago($u['created_at'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
  <div class="card" style="margin-top:18px;"><h3 style="font-size:16px;margin-bottom:12px;">Latest jobs</h3><div class="table-wrap"><table class="dtable"><thead><tr><th>Job</th><th>Client</th><th>Status</th><th>Posted</th></tr></thead><tbody>
  <?php foreach ($jobs as $j): ?><tr><td><a href="<?= e(url('pages/job-details.php?id=' . $j['id'])) ?>"><?= e($j['title']) ?></a></td><td><?= e($j['client']) ?></td><td><?= admin_status_badge($j['status']) ?></td><td><?= e(time_ago($j['created_at'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
</div><div>
  <div class="card"><h3 style="font-size:16px;margin-bottom:12px;">Open reports</h3>
  <?php if (!$reports): ?><p class="fine-print">Nothing to review. 🎉</p><?php endif; ?>
  <?php foreach ($reports as $r): ?><div class="kv-row"><span><b><?= e(ucfirst($r['target_type'])) ?> #<?= (int) $r['target_id'] ?></b><div class="muted"><?= e($r['reason']) ?> · by <?= e($r['reporter']) ?></div></span><a class="link-btn" href="<?= e(url('admin/reports.php')) ?>">Review</a></div><?php endforeach; ?>
  </div></div></div>
<?php admin_end(); ?>
