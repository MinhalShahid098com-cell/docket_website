<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$id = in_int('id'); $action = in_str('action', 10);
$job = db_row('SELECT * FROM jobs WHERE id = ? AND client_id = ?', [$id, $u['id']]);
if (!$job) { json_fail('Job not found.', 404); }

switch ($action) {
    case 'close':
        if ($job['status'] !== 'open' && $job['status'] !== 'pending') { json_fail('Only open jobs can be closed.', 409); }
        db_exec("UPDATE jobs SET status = 'closed', closed_at = ?, updated_at = ? WHERE id = ?", [now(), now(), $id]);
        foreach (db_all("SELECT freelancer_id FROM job_applications WHERE job_id = ? AND status IN ('pending','shortlisted')", [$id]) as $a) {
            notify((int) $a['freelancer_id'], 'job_closed', '"' . $job['title'] . '" was closed by the client.', 'pages/applications.php');
        }
        json_ok('Job closed to new proposals.', ['status' => 'closed']);
    case 'reopen':
        if ($job['status'] !== 'closed') { json_fail('Only closed jobs can be reopened.', 409); }
        if (db_val("SELECT 1 FROM contracts WHERE job_id = ? AND status IN ('active','paused','disputed','completed')", [$id])) { json_fail('This job already has a contract.', 409); }
        $st = setting('require_job_approval', '0') === '1' ? 'pending' : 'open';
        db_exec('UPDATE jobs SET status = ?, closed_at = NULL, updated_at = ? WHERE id = ?', [$st, now(), $id]);
        if ($st === 'open') { dispatch_job_alerts($id); }
        json_ok('Job reopened.', ['status' => $st]);
    case 'publish':
        if ($job['status'] !== 'draft') { json_fail('Only drafts can be published.', 409); }
        if (!$job['category_id'] || (float) $job['budget_max'] <= 0 || mb_strlen($job['description']) < 20) { json_fail('Finish editing the draft (category, budget, description) before publishing.', 422); }
        $st = setting('require_job_approval', '0') === '1' ? 'pending' : 'open';
        db_exec('UPDATE jobs SET status = ?, created_at = ?, updated_at = ? WHERE id = ?', [$st, now(), now(), $id]);
        if ($st === 'open') { dispatch_job_alerts($id); }
        json_ok($st === 'pending' ? 'Submitted for admin approval.' : 'Job published.', ['status' => $st]);
    default:
        json_fail('Unknown action.', 422);
}
