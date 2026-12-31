<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);

if ($u['role'] === 'freelancer') {
    $where = 'a.freelancer_id = ?'; $p = [$u['id']];
    if (($st = in_str('status', 12)) !== '' && in_array($st, ['pending', 'shortlisted', 'rejected', 'accepted', 'withdrawn'], true)) { $where .= ' AND a.status = ?'; $p[] = $st; }
    $rows = db_all(APP_SELECT . " WHERE $where ORDER BY a.created_at DESC, a.id DESC LIMIT 200", $p);
    json_ok('OK', ['applications' => array_map('shape_application', $rows)]);
}

$jobId = in_int('jobId');
$job = db_row('SELECT id, title, status, budget_type, num_freelancers FROM jobs WHERE id = ? AND client_id = ?', [$jobId, $u['id']]);
if (!$job) { json_fail('Job not found.', 404); }
$rows = db_all(APP_SELECT . " WHERE a.job_id = ? AND a.status <> 'withdrawn' ORDER BY FIELD(a.status,'accepted','shortlisted','pending','rejected'), a.created_at DESC", [$jobId]);
json_ok('OK', ['job' => ['id' => (int) $job['id'], 'title' => $job['title'], 'status' => $job['status'], 'budgetType' => $job['budget_type']], 'applications' => array_map('shape_application', $rows)]);
