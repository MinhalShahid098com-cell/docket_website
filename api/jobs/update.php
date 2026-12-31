<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/jobs.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$id = in_int('id');
$job = db_row('SELECT * FROM jobs WHERE id = ? AND client_id = ?', [$id, $u['id']]);
if (!$job) { json_fail('Job not found.', 404); }
if (in_array($job['status'], ['in_progress', 'completed', 'removed'], true)) { json_fail('This job can no longer be edited.', 409); }

[$d, $errors] = job_input_validate();
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

db()->beginTransaction();
db_exec('UPDATE jobs SET category_id = ?, subcategory = ?, title = ?, description = ?, budget_type = ?, budget_min = ?, budget_max = ?, duration_estimate = ?, experience_level = ?,
    deadline = ?, location_type = ?, num_freelancers = ?, urgency = ?, nda = ?, updated_at = ? WHERE id = ?',
    [$d['categoryId'], $d['subcategory'] ?: null, $d['title'], $d['description'], $d['budgetType'], $d['budgetMin'], $d['budgetMax'], $d['durationEstimate'] ?: null,
     $d['experienceLevel'], $d['deadline'] ?: null, $d['locationType'], $d['numFreelancers'], $d['urgency'], $d['nda'], now(), $id]);
save_job_skills($id, $d['skills']);
db()->commit();

foreach ((array) in('removeAttachments', []) as $fid) {
    $f = db_row("SELECT id FROM files WHERE id = ? AND related_type = 'job' AND related_id = ?", [(int) $fid, $id]);
    if ($f) { delete_file_row((int) $f['id']); }
}
$err = save_job_attachments($id, (int) $u['id']);
json_ok('Job updated.' . ($err ? ' (' . $err . ')' : ''), ['id' => $id, 'redirect' => url('pages/job-details.php?id=' . $id)]);
