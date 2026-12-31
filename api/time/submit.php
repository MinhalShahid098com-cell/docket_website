<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$c = load_time_contract($u, in_int('contractId'), 'freelancer');
if ($c['status'] !== 'active') { json_fail('This contract is not active.', 409); }
$ws = in_str('weekStart', 10);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ws) || !strtotime($ws)) { json_fail('Invalid week.', 422); }
$ws = week_start($ws);
if ($ws > gmdate('Y-m-d')) { json_fail('You cannot submit a future week.', 409); }
$pdo = db(); $pdo->beginTransaction();
try {
    $sheet = db_row('SELECT * FROM timesheets WHERE contract_id = ? AND week_start = ? FOR UPDATE', [$c['id'], $ws]);
    if (!sheet_editable($sheet)) { $pdo->rollBack(); json_fail('This week was already ' . $sheet['status'] . '.', 409); }
    if (db_val('SELECT 1 FROM time_entries WHERE contract_id = ? AND work_date BETWEEN ? AND ? AND ended_at IS NULL', [$c['id'], $ws, week_end($ws)])) { $pdo->rollBack(); json_fail('A timer is still running on this contract. Stop it before submitting.', 409); }
    $min = week_minutes((int) $c['id'], $ws);
    if ($min <= 0) { $pdo->rollBack(); json_fail('There is no time logged for that week.', 409); }
    $amount = round($min / 60 * (float) $c['hourly_rate'], 2);
    if ($sheet) { db_exec("UPDATE timesheets SET status = 'submitted', minutes = ?, rate = ?, amount = ?, submitted_by = ?, submitted_at = ?, decided_at = NULL, client_note = NULL WHERE id = ?", [$min, $c['hourly_rate'], $amount, $u['id'], now(), $sheet['id']]); $sid = (int) $sheet['id']; }
    else { $sid = db_insert("INSERT INTO timesheets (contract_id, week_start, status, minutes, rate, amount, submitted_by, submitted_at, created_at) VALUES (?,?,'submitted',?,?,?,?,?,?)", [$c['id'], $ws, $min, $c['hourly_rate'], $amount, $u['id'], now(), now()]); }
    $pdo->commit();
} catch (Throwable $t) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $t; }
notify((int) $c['client_id'], 'timesheet_submitted', $u['name'] . ' submitted a timesheet for "' . $c['job_title'] . '": ' . fmt_hours($min) . ' h — ' . fmt_money($amount) . '.', 'pages/contract-details.php?id=' . $c['id']);
json_ok('Timesheet submitted for approval: ' . fmt_hours($min) . ' h — ' . fmt_money($amount) . '.', ['timesheetId' => $sid, 'amount' => $amount]);
