<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer', 'admin']]);
$c = load_time_contract($u, in_int('contractId'));
$today = gmdate('Y-m-d');
$ws = in_str('week', 10); $ws = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ws) && strtotime($ws)) ? week_start($ws) : week_start($today);
$we = week_end($ws);
$entries = db_all('SELECT te.*, us.name AS uname FROM time_entries te JOIN users us ON us.id = te.user_id WHERE te.contract_id = ? AND te.work_date BETWEEN ? AND ? ORDER BY te.work_date, te.id', [$c['id'], $ws, $we]);
$sheet = timesheet_for((int) $c['id'], $ws);
$minutes = week_minutes((int) $c['id'], $ws);
$running = db_row('SELECT te.*, j.title AS job_title FROM time_entries te JOIN contracts c ON c.id = te.contract_id JOIN jobs j ON j.id = c.job_id WHERE te.user_id = ? AND te.ended_at IS NULL LIMIT 1', [$u['id']]);
$editable = sheet_editable($sheet);
json_ok('OK', [
    'contract' => ['id' => (int) $c['id'], 'jobTitle' => $c['job_title'], 'status' => $c['status'], 'hourlyRate' => (float) $c['hourly_rate'], 'weeklyLimit' => $c['weekly_limit'] ? (int) $c['weekly_limit'] : null,
                   'isClient' => $c['_client'], 'isFreelancerSide' => $c['_free']],
    'week' => ['start' => $ws, 'end' => $we, 'prev' => gmdate('Y-m-d', strtotime($ws . ' UTC') - 7 * 86400), 'next' => $ws < week_start($today) ? gmdate('Y-m-d', strtotime($ws . ' UTC') + 7 * 86400) : null, 'isCurrent' => $ws === week_start($today)],
    'entries' => array_map(fn($e) => ['id' => (int) $e['id'], 'date' => $e['work_date'], 'minutes' => (int) $e['minutes'], 'description' => $e['description'], 'source' => $e['source'],
        'running' => $e['ended_at'] === null, 'startedAt' => iso($e['started_at']), 'user' => ['id' => (int) $e['user_id'], 'name' => $e['uname']],
        'canDelete' => $editable && $c['_free'] && ((int) $e['user_id'] === (int) $u['id'] || (int) $c['freelancer_id'] === (int) $u['id'])], $entries),
    'minutes' => $minutes, 'amount' => round($minutes / 60 * (float) $c['hourly_rate'], 2), 'limitMinutes' => $c['weekly_limit'] ? (int) $c['weekly_limit'] * 60 : null,
    'sheet' => $sheet ? shape_timesheet($sheet) : null, 'editable' => $editable,
    'running' => $running ? ['id' => (int) $running['id'], 'contractId' => (int) $running['contract_id'], 'jobTitle' => $running['job_title'], 'startedAt' => iso($running['started_at']), 'description' => $running['description']] : null,
    'serverNow' => iso(now()),
    'history' => array_map('shape_timesheet', db_all('SELECT * FROM timesheets WHERE contract_id = ? ORDER BY week_start DESC LIMIT 26', [$c['id']])),
]);
