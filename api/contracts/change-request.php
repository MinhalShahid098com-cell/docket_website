<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client', 'freelancer']]);

$mid = in_int('milestoneId'); $type = in_str('type', 10); $reason = in_text('reason', 1500);
$m = db_row('SELECT m.*, c.client_id, c.freelancer_id, c.status AS cstatus, j.title AS job_title FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id JOIN jobs j ON j.id = c.job_id WHERE m.id = ?', [$mid]);
if (!$m || ((int) $m['client_id'] !== (int) $u['id'] && (int) $m['freelancer_id'] !== (int) $u['id'])) { json_fail('Milestone not found.', 404); }
if ($m['cstatus'] !== 'active') { json_fail('Changes can only be requested on active contracts.', 409); }
if (!in_array($m['status'], ['pending', 'funded', 'in_progress', 'revision_requested'], true)) { json_fail('This milestone can no longer be changed (it is already submitted, approved or paid).', 409); }
if (!in_array($type, ['deadline', 'budget'], true)) { json_fail('Choose what you want to change.', 422); }
if (db_val("SELECT 1 FROM contract_change_requests WHERE milestone_id = ? AND type = ? AND status = 'pending'", [$mid, $type])) { json_fail('There is already a pending ' . $type . ' request for this milestone.', 409); }
if (mb_strlen($reason) < 5) { json_fail('Explain why you need this change.', 422, ['reason' => 'Please add a short reason.']); }

$newDate = null; $newAmt = null;
if ($type === 'deadline') {
    $d = in_str('newDueDate', 10); $dt = DateTime::createFromFormat('Y-m-d', $d);
    if (!$dt || $dt->format('Y-m-d') !== $d) { json_fail('Enter a valid date.', 422, ['newDueDate' => 'Enter a valid date.']); }
    if ($d < gmdate('Y-m-d')) { json_fail('The new date cannot be in the past.', 422, ['newDueDate' => 'Date cannot be in the past.']); }
    if ($d === $m['due_date']) { json_fail('That is already the due date.', 422, ['newDueDate' => 'Pick a different date.']); }
    $newDate = $d;
} else {
    $a = round((float) in('newAmount', 0), 2);
    if ($a <= 0 || $a > 1000000) { json_fail('Enter an amount greater than zero.', 422, ['newAmount' => 'Enter a valid amount.']); }
    if (abs($a - (float) $m['amount']) < 0.005) { json_fail('That is already the amount.', 422, ['newAmount' => 'Pick a different amount.']); }
    $newAmt = $a;
}
$id = db_insert('INSERT INTO contract_change_requests (contract_id, milestone_id, requested_by, type, old_due_date, new_due_date, old_amount, new_amount, reason, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
    [$m['contract_id'], $mid, $u['id'], $type, $m['due_date'], $newDate, $m['amount'], $newAmt, $reason, 'pending', now()]);
$other = (int) ($u['id'] == $m['client_id'] ? $m['freelancer_id'] : $m['client_id']);
notify($other, 'change_request', $u['name'] . ' requested a ' . ($type === 'deadline' ? 'new deadline' : 'budget change') . ' on "' . $m['title'] . '".', 'pages/contract-details.php?id=' . $m['contract_id']);
json_ok('Request sent. The other party will be notified.', ['id' => $id]);
