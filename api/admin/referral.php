<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$r = db_row('SELECT * FROM referrals WHERE id = ?', [in_int('id')]);
if (!$r) { json_fail('Referral not found.', 404); }
if ($r['status'] !== 'pending') { json_fail('Only pending referrals can be rejected.', 409); }
db_exec("UPDATE referrals SET status = 'rejected', reason = ? WHERE id = ?", [in_str('reason', 120, 'Rejected by admin'), $r['id']]);
log_admin('reject_referral', 'referral', (int) $r['id'], 'referrer ' . $r['referrer_id'] . ' → ' . $r['referred_id']);
json_ok('Referral rejected.');
