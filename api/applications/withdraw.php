<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$id = in_int('id');
$a = db_row('SELECT a.*, j.title, j.client_id FROM job_applications a JOIN jobs j ON j.id = a.job_id WHERE a.id = ? AND a.freelancer_id = ?', [$id, $u['id']]);
if (!$a) { json_fail('Application not found.', 404); }
if (!in_array($a['status'], ['pending', 'shortlisted'], true)) { json_fail('Only pending or shortlisted applications can be withdrawn.', 409); }
db_exec("UPDATE job_applications SET status = 'withdrawn', updated_at = ? WHERE id = ?", [now(), $id]);
notify((int) $a['client_id'], 'application_withdrawn', $u['name'] . ' withdrew their application for "' . $a['title'] . '".', 'pages/job-applications.php?job=' . $a['job_id']);
json_ok('Application withdrawn.', ['status' => 'withdrawn']);
