<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$id = in_int('id'); $action = in_str('action', 12);
$j = db_row('SELECT * FROM jobs WHERE id = ?', [$id]);
if (!$j) { json_fail('Job not found.', 404); }

switch ($action) {
    case 'approve':
        if ($j['status'] !== 'pending') { json_fail('Only pending jobs can be approved.', 409); }
        db_exec("UPDATE jobs SET status = 'open', updated_at = ? WHERE id = ?", [now(), $id]);
        notify((int) $j['client_id'], 'job_approved', 'Your job "' . $j['title'] . '" was approved and is now live.', 'pages/job-details.php?id=' . $id);
        log_admin('approve_job', 'job', $id, $j['title']);
        dispatch_job_alerts($id);
        json_ok('Job approved.', ['status' => 'open']);
    case 'remove':
        if ($j['status'] === 'removed') { json_fail('Already removed.', 409); }
        db_exec("UPDATE jobs SET status = 'removed', updated_at = ? WHERE id = ?", [now(), $id]);
        notify((int) $j['client_id'], 'job_removed', 'Your job "' . $j['title'] . '" was removed by a moderator.', 'pages/my-jobs.php');
        log_admin('remove_job', 'job', $id, $j['title']);
        json_ok('Job removed.', ['status' => 'removed']);
    case 'restore':
        if ($j['status'] !== 'removed') { json_fail('Job is not removed.', 409); }
        db_exec("UPDATE jobs SET status = 'open', updated_at = ? WHERE id = ?", [now(), $id]);
        log_admin('restore_job', 'job', $id, $j['title']);
        json_ok('Job restored.', ['status' => 'open']);
    case 'close':
        if (!in_array($j['status'], ['open', 'pending'], true)) { json_fail('Only open jobs can be closed.', 409); }
        db_exec("UPDATE jobs SET status = 'closed', closed_at = ?, updated_at = ? WHERE id = ?", [now(), now(), $id]);
        notify((int) $j['client_id'], 'job_closed', 'Your job "' . $j['title'] . '" was closed by a moderator.', 'pages/job-details.php?id=' . $id);
        log_admin('close_job', 'job', $id, $j['title']);
        json_ok('Job closed.', ['status' => 'closed']);
    case 'flag':
        $new = (int) $j['is_flagged'] ? 0 : 1;
        db_exec('UPDATE jobs SET is_flagged = ? WHERE id = ?', [$new, $id]);
        log_admin($new ? 'flag_job' : 'unflag_job', 'job', $id, $j['title']);
        json_ok($new ? 'Job flagged.' : 'Flag cleared.', ['flagged' => (bool) $new]);
    default: json_fail('Unknown action.', 422);
}
