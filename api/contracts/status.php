<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);
$id = in_int('id'); $action = in_str('action', 10);
$pdo = db();
$pdo->beginTransaction();
try {
    $c = db_row('SELECT c.*, j.title AS job_title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.id = ? FOR UPDATE', [$id]);
    if (!$c || ((int) $c['client_id'] !== (int) $u['id'] && (int) $c['freelancer_id'] !== (int) $u['id'])) { $pdo->rollBack(); json_fail('Contract not found.', 404); }
    $otherId = (int) ($u['id'] == $c['client_id'] ? $c['freelancer_id'] : $c['client_id']);

    if ($c['status'] === 'disputed') { $pdo->rollBack(); json_fail('This contract is under dispute. An admin must resolve it first.', 409); }
    if ($action === 'pause') {
        if ($c['status'] !== 'active') { $pdo->rollBack(); json_fail('Only active contracts can be paused.', 409); }
        db_exec("UPDATE contracts SET status = 'paused', updated_at = ? WHERE id = ?", [now(), $id]);
        $msg = 'Contract paused.'; $new = 'paused';
    } elseif ($action === 'resume') {
        if ($c['status'] !== 'paused') { $pdo->rollBack(); json_fail('Only paused contracts can be resumed.', 409); }
        db_exec("UPDATE contracts SET status = 'active', updated_at = ? WHERE id = ?", [now(), $id]);
        $msg = 'Contract resumed.'; $new = 'active';
    } elseif ($action === 'complete') {
        if ($c['type'] !== 'hourly') { $pdo->rollBack(); json_fail('Fixed-price contracts complete automatically when the last milestone is paid.', 409); }
        if ((int) $c['client_id'] !== (int) $u['id']) { $pdo->rollBack(); json_fail('Only the client can complete an hourly contract.', 403); }
        if ($c['status'] !== 'active') { $pdo->rollBack(); json_fail('Only active contracts can be completed.', 409); }
        if (db_val("SELECT 1 FROM timesheets WHERE contract_id = ? AND status = 'submitted'", [$id])) { $pdo->rollBack(); json_fail('Approve or send back the submitted timesheet first.', 409); }
        if (!db_val("SELECT 1 FROM timesheets WHERE contract_id = ? AND status = 'approved'", [$id])) { $pdo->rollBack(); json_fail('Nothing has been billed yet. End the contract instead.', 409); }
        close_running_timers($id);
        db_exec("UPDATE contracts SET status = 'completed', end_date = ?, updated_at = ? WHERE id = ?", [gmdate('Y-m-d'), now(), $id]);
        if (!db_val("SELECT 1 FROM contracts WHERE job_id = ? AND status IN ('active','paused','disputed') AND id <> ?", [$c['job_id'], $id])) { db_exec("UPDATE jobs SET status = 'completed', updated_at = ? WHERE id = ? AND status = 'in_progress'", [now(), $c['job_id']]); }
        $msg = 'Contract completed. You can now leave a review.'; $new = 'completed';
    } elseif ($action === 'end') {
        if (!in_array($c['status'], ['active', 'paused', 'draft'], true)) { $pdo->rollBack(); json_fail('This contract has already ended.', 409); }
        if ($c['type'] === 'hourly') {
            if (db_val("SELECT 1 FROM timesheets WHERE contract_id = ? AND status = 'submitted'", [$id])) { $pdo->rollBack(); json_fail('Approve or send back the submitted timesheet before ending this contract.', 409); }
            close_running_timers($id);
        }
        // refund escrow for milestones that were funded but never released
        foreach (db_all("SELECT * FROM contract_milestones WHERE contract_id = ? AND status IN ('funded','in_progress','submitted','revision_requested','approved') FOR UPDATE", [$id]) as $m) {
            db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, type, gross, fee, net, note, created_at) VALUES (?,?,?,?,?,?,?,?,?)",
                [$c['client_id'], $id, $m['id'], 'refund', $m['amount'], 0, $m['amount'], 'Escrow refunded: ' . $m['title'], now()]);
        }
        db_exec("UPDATE contract_milestones SET status = 'cancelled' WHERE contract_id = ? AND status NOT IN ('released','cancelled')", [$id]);
        db_exec("UPDATE contracts SET status = 'cancelled', end_date = ?, updated_at = ? WHERE id = ?", [gmdate('Y-m-d'), now(), $id]);
        refresh_contract_totals($id);
        db_exec("UPDATE jobs SET status = 'closed', closed_at = ?, updated_at = ? WHERE id = ? AND status = 'in_progress'", [now(), now(), $c['job_id']]);
        $msg = 'Contract ended.'; $new = 'cancelled';
    } else { $pdo->rollBack(); json_fail('Unknown action.', 422); }
    $pdo->commit();
} catch (Throwable $t) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $t; }

notify($otherId, 'contract_' . $new, $u['name'] . ' ' . ($new === 'cancelled' ? 'ended' : $new) . ' the contract for "' . $c['job_title'] . '".', 'pages/contract-details.php?id=' . $id);
json_ok($msg, ['status' => $new]);
