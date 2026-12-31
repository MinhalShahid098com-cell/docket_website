<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
$ws = week_start(gmdate('Y-m-d'));
$where = $u['role'] === 'client' ? 'c.client_id = ?' : CONTRACT_FREELANCER_SQL;
$p = $u['role'] === 'client' ? [$u['id']] : [$u['id'], $u['id']];
$rows = db_all("SELECT c.*, j.title AS job_title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.type = 'hourly' AND c.status IN ('active','paused','completed') AND $where ORDER BY FIELD(c.status,'active','paused','completed'), c.id DESC", $p);
$list = []; $await = [];
foreach ($rows as $c) {
    $sheet = timesheet_for((int) $c['id'], $ws); $min = week_minutes((int) $c['id'], $ws);
    $other = user_mini((int) ($u['role'] === 'client' ? $c['freelancer_id'] : $c['client_id']));
    $list[] = ['id' => (int) $c['id'], 'jobTitle' => $c['job_title'], 'status' => $c['status'], 'hourlyRate' => (float) $c['hourly_rate'], 'weeklyLimit' => $c['weekly_limit'] ? (int) $c['weekly_limit'] : null,
        'weekMinutes' => $min, 'weekAmount' => round($min / 60 * (float) $c['hourly_rate'], 2), 'sheetStatus' => $sheet['status'] ?? 'open', 'other' => $other];
    foreach (db_all("SELECT * FROM timesheets WHERE contract_id = ? AND status IN ('submitted','rejected') ORDER BY week_start", [$c['id']]) as $t) {
        $s = shape_timesheet($t); $s['contractId'] = (int) $c['id']; $s['jobTitle'] = $c['job_title']; $await[] = $s;
    }
}
$running = $u['role'] === 'freelancer' ? db_row('SELECT te.*, j.title AS job_title FROM time_entries te JOIN contracts c ON c.id = te.contract_id JOIN jobs j ON j.id = c.job_id WHERE te.user_id = ? AND te.ended_at IS NULL LIMIT 1', [$u['id']]) : null;
json_ok('OK', ['role' => $u['role'], 'weekStart' => $ws, 'contracts' => $list,
    'attention' => array_values(array_filter($await, fn($s) => $u['role'] === 'client' ? $s['status'] === 'submitted' : $s['status'] === 'rejected')),
    'running' => $running ? ['id' => (int) $running['id'], 'contractId' => (int) $running['contract_id'], 'jobTitle' => $running['job_title'], 'startedAt' => iso($running['started_at'])] : null, 'serverNow' => iso(now())]);
