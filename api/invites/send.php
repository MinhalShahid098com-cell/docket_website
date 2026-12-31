<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$jobId = in_int('jobId'); $fid = in_int('freelancerId'); $msg = in_text('message', 1500);
$job = db_row('SELECT * FROM jobs WHERE id = ? AND client_id = ?', [$jobId, $u['id']]);
if (!$job) { json_fail('Pick one of your jobs to invite them to.', 404); }
if ($job['status'] !== 'open') { json_fail('You can only invite people to open jobs.', 409); }
$f = db_row("SELECT id, name, email, status, pref_jobs, pref_email FROM users WHERE id = ? AND role = 'freelancer'", [$fid]);
if (!$f || $f['status'] !== 'active') { json_fail('Freelancer not found.', 404); }
if (db_val("SELECT 1 FROM job_applications WHERE job_id = ? AND freelancer_id = ? AND status <> 'withdrawn'", [$jobId, $fid])) { json_fail('This freelancer has already applied to that job.', 409); }
$ex = db_row('SELECT id, status FROM job_invites WHERE job_id = ? AND freelancer_id = ?', [$jobId, $fid]);
if ($ex && $ex['status'] === 'pending') { json_fail('You already invited this freelancer to that job.', 409); }
if ($ex && $ex['status'] === 'declined') { json_fail('This freelancer declined an invitation to that job.', 409); }
if ((int) db_val('SELECT COUNT(*) FROM job_invites WHERE client_id = ? AND created_at >= ?', [$u['id'], gmdate('Y-m-d H:i:s', time() - 86400)]) >= 20) { json_fail('You have reached today\'s invitation limit (20). Try again tomorrow.', 429); }

if ($ex) { db_exec("UPDATE job_invites SET status = 'pending', message = ?, created_at = ?, responded_at = NULL WHERE id = ?", [$msg ?: null, now(), $ex['id']]); $id = (int) $ex['id']; }
else { $id = db_insert('INSERT INTO job_invites (job_id, client_id, freelancer_id, message, status, created_at) VALUES (?,?,?,?,?,?)', [$jobId, $u['id'], $fid, $msg ?: null, 'pending', now()]); }
notify($fid, 'invite', $u['name'] . ' invited you to apply to "' . $job['title'] . '".', 'pages/invitations.php');
if ((int) $f['pref_email'] === 1) {
    send_mail($f['email'], 'You were invited to a job on Docket', "Hi " . explode(' ', $f['name'])[0] . ",\n\n" . $u['name'] . " invited you to apply to:\n" . $job['title'] . "\n\n" . ($msg ? "\"$msg\"\n\n" : '') . abs_url('pages/job-details.php?id=' . $jobId) . "\n");
}
json_ok('Invitation sent to ' . explode(' ', $f['name'])[0] . '.', ['id' => $id]);
