<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
$action = in_str('action', 8); $note = in_text('note', 1000);
if (!in_array($action, ['approve', 'reject'], true)) { json_fail('Unknown action.', 422); }
$pdo = db(); $pdo->beginTransaction();
try {
    $t = db_row('SELECT * FROM timesheets WHERE id = ? FOR UPDATE', [in_int('id')]);
    $c = $t ? db_row('SELECT c.*, j.title AS job_title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.id = ? FOR UPDATE', [$t['contract_id']]) : null;
    if (!$t || !$c || (int) $c['client_id'] !== (int) $u['id']) { $pdo->rollBack(); json_fail('Timesheet not found.', 404); }
    if ($t['status'] !== 'submitted') { $pdo->rollBack(); json_fail('This timesheet is not awaiting approval.', 409); }
    if ($c['status'] !== 'active') { $pdo->rollBack(); json_fail('The contract is ' . $c['status'] . '.', 409); }
    $label = gmdate('M j', strtotime($t['week_start'] . ' UTC')) . ' – ' . gmdate('M j', strtotime(week_end($t['week_start']) . ' UTC'));
    if ($action === 'reject') {
        if (mb_strlen($note) < 5) { $pdo->rollBack(); json_fail('Tell the freelancer what to fix.', 422, ['note' => 'Please add a short reason.']); }
        db_exec("UPDATE timesheets SET status = 'rejected', client_note = ?, decided_at = ? WHERE id = ?", [$note, now(), $t['id']]);
        $pdo->commit();
        notify_freelancer_side($c, 'timesheet_rejected', 'Your timesheet for ' . $label . ' was sent back: ' . mb_strimwidth($note, 0, 150, '…'), 'pages/contract-details.php?id=' . $c['id']);
        json_ok('Timesheet sent back to the freelancer.', ['status' => 'rejected']);
    }
    $gross = (float) $t['amount'];
    $prior = (float) db_val("SELECT COALESCE(SUM(t2.gross),0) FROM transactions t2 JOIN contracts c2 ON c2.id = t2.contract_id WHERE t2.type = 'release' AND c2.freelancer_id = ? AND c2.client_id = ?", [$c['freelancer_id'], $c['client_id']]);
    $fee = service_fee_for($prior, $gross); $net = round($gross - $fee, 2);
    db_exec("UPDATE timesheets SET status = 'approved', client_note = ?, decided_at = ? WHERE id = ?", [$note ?: null, now(), $t['id']]);
    db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, timesheet_id, type, gross, fee, net, note, created_at) VALUES (?,?,NULL,?,'escrow_fund',?,0,?,?,?)",
        [$c['client_id'], $c['id'], $t['id'], $gross, $gross, 'Billed: week ' . $label . ' (' . fmt_hours((int) $t['minutes']) . ' h)', now()]);
    payout_split($c, $gross, $fee, $net, null, (int) $t['id'], 'Hourly: week ' . $label . ' (' . fmt_hours((int) $t['minutes']) . ' h, service fee ' . fmt_money($fee) . ')');
    db_exec("UPDATE contracts SET total_amount = (SELECT COALESCE(SUM(amount),0) FROM timesheets WHERE contract_id = ? AND status = 'approved'), updated_at = ? WHERE id = ?", [$c['id'], now(), $c['id']]);
    $pdo->commit();
} catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
notify_freelancer_side($c, 'timesheet_approved', 'Timesheet for ' . $label . ' approved — ' . fmt_money($gross) . ' billed' . (empty($c['agency_id']) ? ' (' . fmt_money($net) . ' after service fee)' : '') . '.', 'pages/payments.php');
referral_try_reward((int) $c['client_id']); referral_try_reward((int) $c['freelancer_id']);
json_ok('Timesheet approved and paid (simulated).', ['status' => 'approved', 'net' => $net]);
