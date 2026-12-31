<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$id = in_int('id'); $delete = in_bool('delete');
$m = db_row('SELECT m.*, c.client_id, c.freelancer_id FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE m.id = ?', [$id]);
if (!$m || (int) $m['client_id'] !== (int) $u['id']) { json_fail('Milestone not found.', 404); }
if ($m['status'] !== 'pending') { json_fail('Only unfunded milestones can be edited or removed.', 409); }

if ($delete) {
    if ((int) db_val("SELECT COUNT(*) FROM contract_milestones WHERE contract_id = ? AND status <> 'cancelled'", [$m['contract_id']]) <= 1) { json_fail('A contract needs at least one milestone.', 409); }
    db_exec("UPDATE contract_milestones SET status = 'cancelled' WHERE id = ?", [$id]);
    refresh_contract_totals((int) $m['contract_id']);
    json_ok('Milestone removed.');
}
$title = in_str('title', 150); $amount = round((float) in('amount', 0), 2); $due = in_str('dueDate', 10);
if (mb_strlen($title) < 2) { json_fail('Give the milestone a title.', 422, ['title' => 'Title required.']); }
if ($amount <= 0) { json_fail('Enter an amount greater than zero.', 422, ['amount' => 'Amount required.']); }
if ($due !== '') { $dt = DateTime::createFromFormat('Y-m-d', $due); if (!$dt || $dt->format('Y-m-d') !== $due) { json_fail('Enter a valid date.', 422, ['dueDate' => 'Invalid date.']); } }
db_exec('UPDATE contract_milestones SET title = ?, description = ?, amount = ?, due_date = ? WHERE id = ?', [$title, in_text('description', 1500) ?: null, $amount, $due ?: null, $id]);
refresh_contract_totals((int) $m['contract_id']);
json_ok('Milestone updated.');
