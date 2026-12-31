<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
require_once __DIR__ . '/../../includes/jobs.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

[$d, $errors] = job_input_validate();
$asDraft = in_str('status', 10) === 'draft';
if ($asDraft) { // drafts only need a title
    $errors = array_intersect_key($errors, ['title' => 1]);
    if ($d['budgetMax'] <= 0) { $d['budgetMax'] = $d['budgetMin'] = 0; }
    if (!$d['categoryId']) { $d['categoryId'] = null; }
}
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

$status = $asDraft ? 'draft' : (setting('require_job_approval', '0') === '1' ? 'pending' : 'open');
db()->beginTransaction();
$id = db_insert('INSERT INTO jobs (client_id, category_id, subcategory, title, description, budget_type, budget_min, budget_max, duration_estimate, experience_level, deadline, location_type, num_freelancers, urgency, nda, status, created_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
    [$u['id'], $d['categoryId'] ?: null, $d['subcategory'] ?: null, $d['title'], $d['description'], $d['budgetType'], $d['budgetMin'], $d['budgetMax'], $d['durationEstimate'] ?: null,
     $d['experienceLevel'], $d['deadline'] ?: null, $d['locationType'], $d['numFreelancers'], $d['urgency'], $d['nda'], $status, now()]);
save_job_skills($id, $d['skills']);
db()->commit();

$err = save_job_attachments($id, (int) $u['id']);
if ($status === 'open') { dispatch_job_alerts($id); }
$msg = $asDraft ? 'Draft saved.' : ($status === 'pending' ? 'Job submitted — it will go live once an admin approves it.' : 'Job published successfully.');
if ($err) { $msg .= ' (Some attachments were not saved: ' . $err . ')'; }
json_ok($msg, ['id' => $id, 'status' => $status, 'redirect' => url('pages/job-details.php?id=' . $id)]);
