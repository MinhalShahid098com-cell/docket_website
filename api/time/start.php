<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$c = load_time_contract($u, in_int('contractId'), 'freelancer');
if ($c['status'] !== 'active') { json_fail('This contract is not active.', 409); }
$run = db_row('SELECT te.contract_id FROM time_entries te WHERE te.user_id = ? AND te.ended_at IS NULL LIMIT 1', [$u['id']]);
if ($run) { json_fail('You already have a timer running' . ((int) $run['contract_id'] === (int) $c['id'] ? ' on this contract' : ' on another contract') . '. Stop it first.', 409); }
$today = gmdate('Y-m-d'); $ws = week_start($today);
if (!sheet_editable(timesheet_for((int) $c['id'], $ws))) { json_fail('This week\'s timesheet is already submitted. Time can only be added to open weeks.', 409); }
if ($c['weekly_limit'] && week_minutes((int) $c["id"], $ws) >= (int) $c['weekly_limit'] * 60) { json_fail('You have reached the weekly limit of ' . (int) $c['weekly_limit'] . ' hours on this contract.', 409); }
$id = db_insert("INSERT INTO time_entries (contract_id, user_id, work_date, minutes, description, source, started_at, created_at) VALUES (?,?,?,?,?,'timer',?,?)",
    [$c['id'], $u['id'], $today, 0, in_str('description', 255) ?: null, now(), now()]);
json_ok('Timer started.', ['id' => $id, 'startedAt' => iso(now())]);
