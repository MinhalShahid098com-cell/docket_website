<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);
$cid = in_int('contractId');
$c = contract_row_for($cid, $u);
if (!$c) { json_fail('Contract not found.', 404); }
if (!in_array($c['status'], ['active', 'paused', 'completed'], true)) { json_fail('A dispute cannot be opened on this contract.', 409); }
$reason = in_text('reason', 3000);
if (mb_strlen($reason) < 20) { json_fail('Explain what went wrong in at least 20 characters.', 422, ['reason' => 'Please give more detail.']); }
if (db_val("SELECT 1 FROM disputes WHERE contract_id = ? AND status <> 'resolved'", [$cid])) { json_fail('There is already an open dispute on this contract.', 409); }
$mid = in_int('milestoneId');
if ($mid && !db_val('SELECT 1 FROM contract_milestones WHERE id = ? AND contract_id = ?', [$mid, $cid])) { $mid = 0; }
$id = db_insert('INSERT INTO disputes (contract_id, milestone_id, opened_by, reason, status, created_at) VALUES (?,?,?,?,?,?)', [$cid, $mid ?: null, $u['id'], $reason, 'open', now()]);
if ($c['status'] !== 'completed') { db_exec("UPDATE contracts SET status = 'disputed', updated_at = ? WHERE id = ?", [now(), $cid]); }
$other = (int) ($u['id'] == $c['client_id'] ? $c['freelancer_id'] : $c['client_id']);
notify($other, 'dispute_opened', $u['name'] . ' opened a dispute on a contract.', 'pages/dispute-details.php?id=' . $id);
foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $a) { notify((int) $a['id'], 'dispute_opened', 'New dispute #' . $id . ' needs review.', 'admin/disputes.php'); }
json_ok('Dispute submitted. Docket support will review it.', ['id' => $id, 'redirect' => url('pages/dispute-details.php?id=' . $id)]);
