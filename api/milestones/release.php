<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
db()->beginTransaction();
[$m, $c] = load_milestone_for($u, in_int('id'), 'client');
if ($m['status'] !== 'approved') { db()->rollBack(); json_fail('Approve the work before releasing payment.', 409); }
$gross = (float) $m['amount'];
$prior = (float) db_val("SELECT COALESCE(SUM(t.gross),0) FROM transactions t JOIN contracts c2 ON c2.id = t.contract_id
    WHERE t.type = 'release' AND c2.freelancer_id = ? AND c2.client_id = ?", [$c['freelancer_id'], $c['client_id']]);
$fee = service_fee_for($prior, $gross);
$net = round($gross - $fee, 2);
db_exec("UPDATE contract_milestones SET status = 'released', released_at = ? WHERE id = ?", [now(), $m['id']]);
payout_split($c, $gross, $fee, $net, (int) $m['id'], null, 'Released: ' . $m['title'] . ' (service fee ' . fmt_money($fee) . ')');
$done = complete_contract_if_done((int) $c['id']);
db()->commit();
notify_freelancer_side($c, 'milestone_released', $u['name'] . ' released payment for "' . $m['title'] . '" — ' . fmt_money($net) . ' after service fee.', 'pages/payments.php');
referral_try_reward((int) $c['client_id']); referral_try_reward((int) $c['freelancer_id']);
if ($done) {
    notify_freelancer_side($c, 'contract_completed', 'Contract for "' . $c['job_title'] . '" is complete. Leave a review!', 'pages/contract-details.php?id=' . $c['id']);
    notify((int) $c['client_id'], 'contract_completed', 'Contract for "' . $c['job_title'] . '" is complete. Leave a review!', 'pages/contract-details.php?id=' . $c['id']);
}
json_ok($done ? 'Payment released. The contract is complete.' : 'Payment released.', ['status' => 'released', 'contractCompleted' => $done, 'net' => $net]);
