<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$id = in_int('id'); $action = in_str('action', 15);
$d = db_row('SELECT d.*, c.client_id, c.freelancer_id, c.status AS contract_status FROM disputes d JOIN contracts c ON c.id = d.contract_id WHERE d.id = ?', [$id]);
if (!$d) { json_fail('Dispute not found.', 404); }
if ($d['status'] === 'resolved') { json_fail('This dispute is already resolved.', 409); }

if ($action === 'status') {
    $s = in_str('value', 15);
    if (!in_array($s, ['under_review', 'waiting'], true)) { json_fail('Invalid status.', 422); }
    db_exec('UPDATE disputes SET status = ?, updated_at = ? WHERE id = ?', [$s, now(), $id]);
    foreach ([$d['client_id'], $d['freelancer_id']] as $uid) { notify((int) $uid, 'dispute_update', 'Your dispute is now: ' . str_replace('_', ' ', $s) . '.', 'pages/dispute-details.php?id=' . $id); }
    log_admin('dispute_status', 'dispute', $id, $s);
    json_ok('Dispute updated.', ['status' => $s]);
}
if ($action === 'resolve') {
    $res = in_text('resolution', 2000);
    if (mb_strlen($res) < 5) { json_fail('Add a short resolution note.', 422, ['resolution' => 'Resolution note required.']); }
    $outcome = in_str('outcome', 10, 'resume');   // resume | cancel
    db()->beginTransaction();
    db_exec("UPDATE disputes SET status = 'resolved', resolution = ?, resolved_by = ?, updated_at = ? WHERE id = ?", [$res, $a['id'], now(), $id]);
    if ($d['contract_status'] === 'disputed') {
        if ($outcome === 'cancel') {
            foreach (db_all("SELECT * FROM contract_milestones WHERE contract_id = ? AND status IN ('funded','in_progress','submitted','revision_requested','approved')", [$d['contract_id']]) as $m) {
                db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, type, gross, fee, net, note, created_at) VALUES (?,?,?,?,?,?,?,?,?)",
                    [$d['client_id'], $d['contract_id'], $m['id'], 'refund', $m['amount'], 0, $m['amount'], 'Escrow refunded after dispute: ' . $m['title'], now()]);
            }
            db_exec("UPDATE contract_milestones SET status = 'cancelled' WHERE contract_id = ? AND status NOT IN ('released','cancelled')", [$d['contract_id']]);
            db_exec("UPDATE contracts SET status = 'cancelled', end_date = ?, updated_at = ? WHERE id = ?", [gmdate('Y-m-d'), now(), $d['contract_id']]);
            refresh_contract_totals((int) $d['contract_id']);
            db_exec("UPDATE jobs SET status = 'closed', closed_at = ?, updated_at = ? WHERE id = (SELECT job_id FROM contracts WHERE id = ?) AND status = 'in_progress'", [now(), now(), $d['contract_id']]);
        } else {
            db_exec("UPDATE contracts SET status = 'active', updated_at = ? WHERE id = ?", [now(), $d['contract_id']]);
        }
    }
    db()->commit();
    foreach ([$d['client_id'], $d['freelancer_id']] as $uid) { notify((int) $uid, 'dispute_resolved', 'Your dispute was resolved.', 'pages/dispute-details.php?id=' . $id); }
    log_admin('resolve_dispute', 'dispute', $id, $outcome);
    json_ok('Dispute resolved.', ['status' => 'resolved']);
}
json_fail('Unknown action.', 422);
