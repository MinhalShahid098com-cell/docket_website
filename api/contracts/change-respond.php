<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);
$id = in_int('id'); $action = in_str('action', 10);
if (!in_array($action, ['accept', 'decline', 'cancel'], true)) { json_fail('Unknown action.', 422); }

$pdo = db(); $pdo->beginTransaction();
try {
    $r = db_row('SELECT * FROM contract_change_requests WHERE id = ? FOR UPDATE', [$id]);
    $c = $r ? db_row('SELECT * FROM contracts WHERE id = ? FOR UPDATE', [$r['contract_id']]) : null;
    if (!$r || !$c || ((int) $c['client_id'] !== (int) $u['id'] && (int) $c['freelancer_id'] !== (int) $u['id'])) { $pdo->rollBack(); json_fail('Request not found.', 404); }
    if ($r['status'] !== 'pending') { $pdo->rollBack(); json_fail('This request was already ' . $r['status'] . '.', 409); }
    $mine = (int) $r['requested_by'] === (int) $u['id'];
    if ($action === 'cancel' && !$mine) { $pdo->rollBack(); json_fail('Only the person who made the request can cancel it.', 403); }
    if ($action !== 'cancel' && $mine) { $pdo->rollBack(); json_fail('The other party must answer this request.', 403); }
    $m = db_row('SELECT * FROM contract_milestones WHERE id = ? FOR UPDATE', [$r['milestone_id']]);
    $other = (int) $r['requested_by'];

    if ($action === 'accept') {
        if ($c['status'] !== 'active') { $pdo->rollBack(); json_fail('The contract is not active.', 409); }
        if (!in_array($m['status'], ['pending', 'funded', 'in_progress', 'revision_requested'], true)) { $pdo->rollBack(); json_fail('The milestone changed in the meantime and can no longer be edited.', 409); }
        if ($r['type'] === 'deadline') {
            db_exec('UPDATE contract_milestones SET due_date = ? WHERE id = ?', [$r['new_due_date'], $m['id']]);
        } else {
            $diff = round((float) $r['new_amount'] - (float) $m['amount'], 2);
            db_exec('UPDATE contract_milestones SET amount = ? WHERE id = ?', [$r['new_amount'], $m['id']]);
            if ($m['status'] !== 'pending' && abs($diff) > 0.004) {   // escrow already funded -> adjust the held amount (simulated)
                db_insert('INSERT INTO transactions (user_id, contract_id, milestone_id, type, gross, fee, net, note, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$c['client_id'], $c['id'], $m['id'], $diff > 0 ? 'escrow_fund' : 'refund', abs($diff), 0, abs($diff), ($diff > 0 ? 'Escrow topped up: ' : 'Escrow reduced: ') . $m['title'], now()]);
            }
            refresh_contract_totals((int) $c['id']);
        }
        db_exec("UPDATE contract_change_requests SET status = 'accepted', responded_at = ? WHERE id = ?", [now(), $id]);
        $msg = 'Change accepted and applied.'; $note = ' accepted your change request for "' . $m['title'] . '".';
    } elseif ($action === 'decline') {
        db_exec("UPDATE contract_change_requests SET status = 'declined', responded_at = ? WHERE id = ?", [now(), $id]);
        $msg = 'Request declined.'; $note = ' declined your change request for "' . $m['title'] . '".';
    } else {
        db_exec("UPDATE contract_change_requests SET status = 'cancelled', responded_at = ? WHERE id = ?", [now(), $id]);
        $msg = 'Request cancelled.'; $note = null;
        $other = (int) ($u['id'] == $c['client_id'] ? $c['freelancer_id'] : $c['client_id']);
    }
    $pdo->commit();
} catch (Throwable $t) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $t; }
if ($note) { notify($other, 'change_' . $action, $u['name'] . $note, 'pages/contract-details.php?id=' . $c['id']); }
json_ok($msg, ['status' => $action === 'accept' ? 'accepted' : ($action === 'decline' ? 'declined' : 'cancelled')]);
