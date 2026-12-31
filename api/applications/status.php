<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$id = in_int('id'); $new = in_str('status', 12);
if (!in_array($new, ['shortlisted', 'rejected', 'pending'], true)) { json_fail('Invalid status.', 422); }
$a = db_row('SELECT a.*, j.title, j.client_id, j.status AS job_status FROM job_applications a JOIN jobs j ON j.id = a.job_id WHERE a.id = ?', [$id]);
if (!$a || (int) $a['client_id'] !== (int) $u['id']) { json_fail('Application not found.', 404); }
if (in_array($a['status'], ['accepted', 'withdrawn'], true)) { json_fail('This application can no longer be changed.', 409); }
if ($a['status'] === $new) { json_fail('Already ' . $new . '.', 409); }

db_exec('UPDATE job_applications SET status = ?, updated_at = ? WHERE id = ?', [$new, now(), $id]);
$fid = (int) $a['freelancer_id'];
if ($new === 'shortlisted') { notify($fid, 'application_shortlisted', 'Your application for "' . $a['title'] . '" was shortlisted.', 'pages/applications.php'); }
if ($new === 'rejected')    { notify($fid, 'application_rejected', 'Your application for "' . $a['title'] . '" was not selected.', 'pages/applications.php'); }
json_ok($new === 'shortlisted' ? 'Shortlisted.' : ($new === 'rejected' ? 'Application rejected.' : 'Moved back to pending.'), ['status' => $new]);
