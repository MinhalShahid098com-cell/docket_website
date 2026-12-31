<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);
$id = in_int('id');
$job = db_row('SELECT * FROM jobs WHERE id = ? AND client_id = ?', [$id, $u['id']]);
if (!$job) { json_fail('Job not found.', 404); }
if (db_val('SELECT 1 FROM contracts WHERE job_id = ?', [$id])) { json_fail('This job has a contract, so it cannot be deleted. Close it instead.', 409); }
foreach (db_all("SELECT freelancer_id FROM job_applications WHERE job_id = ? AND status IN ('pending','shortlisted')", [$id]) as $a) {
    notify((int) $a['freelancer_id'], 'job_closed', '"' . $job['title'] . '" was removed by the client.', 'pages/applications.php');
}
foreach (db_all("SELECT id FROM files WHERE related_type = 'job' AND related_id = ?", [$id]) as $f) { delete_file_row((int) $f['id']); }
db_exec('DELETE FROM jobs WHERE id = ?', [$id]);
json_ok('Job deleted.', ['redirect' => url('pages/my-jobs.php')]);
