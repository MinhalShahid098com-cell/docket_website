<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/milestones.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$cid = in_int('contractId');
$title = in_str('title', 150); $desc = in_text('description', 1500);
$amount = round((float) in('amount', 0), 2); $due = in_str('dueDate', 10);
$errors = [];
if (mb_strlen($title) < 2) { $errors['title'] = 'Give the milestone a title.'; }
if ($amount <= 0 || $amount > 1000000) { $errors['amount'] = 'Enter an amount greater than zero.'; }
if ($due !== '') { $dt = DateTime::createFromFormat('Y-m-d', $due); if (!$dt || $dt->format('Y-m-d') !== $due) { $errors['dueDate'] = 'Enter a valid date.'; } }
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

$c = db_row('SELECT * FROM contracts WHERE id = ? AND client_id = ?', [$cid, $u['id']]);
if (!$c) { json_fail('Contract not found.', 404); }
if (!in_array($c['status'], ['active', 'paused', 'draft'], true)) { json_fail('Milestones can only be added to open contracts.', 409); }

$order = (int) db_val('SELECT COALESCE(MAX(sort_order),0)+1 FROM contract_milestones WHERE contract_id = ?', [$cid]);
$id = db_insert('INSERT INTO contract_milestones (contract_id, title, description, amount, due_date, status, sort_order, created_at) VALUES (?,?,?,?,?,?,?,?)',
    [$cid, $title, $desc ?: null, $amount, $due ?: null, 'pending', $order, now()]);
refresh_contract_totals($cid);
notify_freelancer_side($c, 'milestone_created', 'A new milestone was added: "' . $title . '" — ' . fmt_money($amount) . '.', 'pages/contract-details.php?id=' . $cid);
json_ok('Milestone added.', ['id' => $id]);
