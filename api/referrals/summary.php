<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
$uid = (int) $u['id'];
if (empty($u['referral_code'])) { db_exec('UPDATE users SET referral_code = ? WHERE id = ?', [new_referral_code(), $uid]); $u = currentUser(true); }
$rows = db_all('SELECT r.*, us.name FROM referrals r JOIN users us ON us.id = r.referred_id WHERE r.referrer_id = ? ORDER BY r.id DESC LIMIT 100', [$uid]);
$cnt = fn($s) => count(array_filter($rows, fn($r) => $r['status'] === $s));
json_ok('OK', [
    'code' => $u['referral_code'], 'link' => abs_url('register.php?ref=' . $u['referral_code']), 'bonus' => referral_bonus_amount(),
    'stats' => ['signups' => count($rows), 'pending' => $cnt('pending'), 'rewarded' => $cnt('rewarded'), 'rejected' => $cnt('rejected'),
                'earned' => (float) db_val("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = ? AND type = 'bonus'", [$uid]), 'available' => freelancer_wallet($uid)['available']],
    'referrals' => array_map(fn($r) => ['name' => explode(' ', $r['name'])[0] . ' ' . mb_substr(trim(strrchr(' ' . $r['name'], ' ')), 0, 1) . '.', 'status' => $r['status'], 'reason' => $r['reason'], 'reward' => $r['reward'] !== null ? (float) $r['reward'] : null, 'createdAt' => iso($r['created_at'])], $rows),
]);
