<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
$me = admin_start('admin-users', 'Users');
$q = clean_str($_GET['q'] ?? '', 80); $role = $_GET['role'] ?? ''; $status = $_GET['status'] ?? '';
$where = ['1=1']; $p = [];
if ($q !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ?)'; $p[] = admin_like($q); $p[] = admin_like($q); }
if (in_array($role, ['client', 'freelancer', 'admin'], true)) { $where[] = 'u.role = ?'; $p[] = $role; }
if (in_array($status, ['active', 'suspended', 'pending'], true)) { $where[] = 'u.status = ?'; $p[] = $status; }
[$page_n, $per, $off] = paginate_params(15);
$total = (int) db_val('SELECT COUNT(*) FROM users u WHERE ' . implode(' AND ', $where), $p);
$rows = db_all('SELECT u.*, (SELECT COUNT(*) FROM jobs j WHERE j.client_id = u.id) AS jobs_n, (SELECT COUNT(*) FROM job_applications a WHERE a.freelancer_id = u.id) AS apps_n
    FROM users u WHERE ' . implode(' AND ', $where) . " ORDER BY u.id DESC LIMIT $per OFFSET $off", $p);
?>
<div class="page-head"><div><h1>Users</h1><p class="sub"><?= number_format($total) ?> account<?= $total === 1 ? '' : 's' ?></p></div></div>
<form class="admin-toolbar" method="get">
  <input type="search" name="q" placeholder="Search name or email" value="<?= e($q) ?>">
  <select name="role"><option value="">All roles</option><?php foreach (['client', 'freelancer', 'admin'] as $r): ?><option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select>
  <select name="status"><option value="">All statuses</option><?php foreach (['active', 'suspended', 'pending'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <button class="btn btn-primary btn-sm" type="submit">Filter</button>
</form>
<div class="table-wrap"><table class="dtable"><thead><tr><th>User</th><th>Role</th><th>Status</th><th>Activity</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $u): $self = (int) $u['id'] === (int) $me['id']; $isAdmin = $u['role'] === 'admin'; ?>
<tr>
  <td><a href="<?= e(url('pages/freelancer-profile.php?id=' . $u['id'])) ?>"><b><?= e($u['name']) ?></b></a> <?= $u['id_verified'] ? '<span class="badge badge-teal" style="font-size:10px;">ID</span>' : '' ?><div class="muted"><?= e($u['email']) ?></div></td>
  <td><?= e(ucfirst($u['role'])) ?></td><td><?= admin_status_badge($u['status']) ?></td>
  <td class="muted"><?= $u['role'] === 'client' ? (int) $u['jobs_n'] . ' jobs' : ($u['role'] === 'freelancer' ? (int) $u['apps_n'] . ' proposals' : '—') ?></td>
  <td class="muted"><?= e(gmdate('M j, Y', strtotime($u['created_at'] . ' UTC'))) ?></td>
  <td><div class="table-actions">
    <?php if (!$isAdmin && !$self): ?>
      <?php if ($u['status'] === 'suspended'): ?><button class="btn btn-teal" data-admin="api/admin/user.php" data-id="<?= (int) $u['id'] ?>" data-do="activate">Activate</button>
      <?php else: ?><button class="btn btn-outline" data-admin="api/admin/user.php" data-id="<?= (int) $u['id'] ?>" data-do="suspend" data-confirm="Suspend <?= e($u['name']) ?>? They will be logged out and unable to sign in.">Suspend</button><?php endif; ?>
      <button class="btn btn-ghost" data-admin="api/admin/user.php" data-id="<?= (int) $u['id'] ?>" data-do="verify"><?= $u['id_verified'] ? 'Unverify' : 'Verify ID' ?></button>
      <button class="btn btn-ghost" data-admin="api/admin/user.php" data-id="<?= (int) $u['id'] ?>" data-do="role" data-extra='{"role":"<?= $u['role'] === 'client' ? 'freelancer' : 'client' ?>"}' data-confirm="Change role to <?= $u['role'] === 'client' ? 'freelancer' : 'client' ?>?">→ <?= $u['role'] === 'client' ? 'Freelancer' : 'Client' ?></button>
      <button class="btn btn-danger" data-admin="api/admin/user.php" data-id="<?= (int) $u['id'] ?>" data-do="delete" data-confirm="Permanently delete <?= e($u['name']) ?> and all their data?" data-danger="1">Delete</button>
    <?php else: ?><span class="muted"><?= $self ? 'You' : 'Protected' ?></span><?php endif; ?>
  </div></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:30px;">No users match.</td></tr><?php endif; ?>
</tbody></table></div>
<?= admin_pager($total, $page_n, $per) ?>
<?php admin_end(); ?>
