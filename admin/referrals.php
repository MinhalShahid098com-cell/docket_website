<?php
define('DOCKET', true);
require_once __DIR__ . '/../includes/admin.php';
admin_start('admin-referrals', 'Referrals');
$status = $_GET['status'] ?? '';
$where = in_array($status, ['pending', 'rewarded', 'rejected'], true) ? 'r.status = ?' : '1=1'; $p = $where === '1=1' ? [] : [$status];
[$pg, $per, $off] = paginate_params(20);
$total = (int) db_val("SELECT COUNT(*) FROM referrals r WHERE $where", $p);
$rows = db_all("SELECT r.*, a.name AS referrer, b.name AS referred, b.signup_ip FROM referrals r JOIN users a ON a.id = r.referrer_id JOIN users b ON b.id = r.referred_id WHERE $where ORDER BY r.id DESC LIMIT $per OFFSET $off", $p);
$paid = (float) db_val("SELECT COALESCE(SUM(net),0) FROM transactions WHERE type = 'bonus'");
?>
<div class="page-head"><div><h1>Referrals</h1><p class="sub">Bonus: <?= e(fmt_money(referral_bonus_amount())) ?> per referral · <?= e(fmt_money($paid)) ?> paid so far. Change the amount in Settings.</p></div></div>
<div class="tabbar"><?php foreach (['' => 'All', 'pending' => 'Pending', 'rewarded' => 'Rewarded', 'rejected' => 'Rejected'] as $k => $l): ?><a href="?status=<?= $k ?>"><button type="button" class="<?= $status === $k ? 'active' : '' ?>"><?= $l ?></button></a><?php endforeach; ?></div>
<div class="table-wrap"><table class="dtable"><thead><tr><th>Referrer</th><th>Referred</th><th>Status</th><th>Reward</th><th>Date</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['referrer']) ?></td><td><?= e($r['referred']) ?><div class="muted"><?= e((string) $r['signup_ip']) ?></div></td><td><?= admin_status_badge($r['status']) ?><?php if ($r['reason']): ?><div class="muted"><?= e($r['reason']) ?></div><?php endif; ?></td>
<td><?= $r['reward'] !== null ? e(fmt_money($r['reward'])) : '—' ?></td><td class="muted"><?= e(time_ago($r['created_at'])) ?></td>
<td><?php if ($r['status'] === 'pending'): ?><button class="btn btn-danger btn-sm" data-admin="api/admin/referral.php" data-id="<?= (int) $r['id'] ?>" data-do="reject" data-confirm="Reject this referral? No bonus will be paid." data-danger="1">Reject</button><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:30px;">No referrals yet.</td></tr><?php endif; ?></tbody></table></div>
<?= admin_pager($total, $pg, $per) ?>
<?php admin_end(); ?>
