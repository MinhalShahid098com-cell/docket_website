<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);

$jobId = in_int('jobId');
$job = db_row('SELECT * FROM jobs WHERE id = ?', [$jobId]);
if (!$job || $job['status'] !== 'open') { json_fail('This job is not accepting proposals.', 409); }
if ((int) $job['client_id'] === (int) $u['id']) { json_fail('You cannot apply to your own job.', 403); }

$cover = in_text('coverLetter', 3000);
$price = (float) in('price', 0);
$time  = in_str('deliveryTime', 80);
$errors = [];
if (mb_strlen($cover) < 30)  { $errors['coverLetter'] = 'Write at least a couple of sentences (30+ characters).'; }
if ($price <= 0 || $price > 1000000) { $errors['price'] = 'Enter a valid price.'; }
if ($time === '')            { $errors['deliveryTime'] = 'Tell the client how long you need.'; }

$agencyId = null;
if (in_bool('asAgency')) {
    $ag = db_row("SELECT id FROM agencies WHERE owner_id = ? AND status = 'active'", [$u['id']]);
    if (!$ag) { json_fail('You need to create your agency first (Agency page).', 422, ['asAgency' => 'No active agency.']); }
    $agencyId = (int) $ag['id'];
}
$pi = in_int('portfolioItemId');
if ($pi && !db_val('SELECT 1 FROM portfolio_items WHERE id = ? AND user_id = ?', [$pi, $u['id']])) { $pi = 0; }

$milestones = [];
if ($job['budget_type'] === 'fixed') {
    $raw = in('milestones', []);
    if (is_string($raw)) { $raw = json_decode($raw, true) ?: []; }
    if (is_array($raw)) {
        foreach (array_slice($raw, 0, 10) as $m) {
            $t = clean_str($m['title'] ?? '', 150); $a = (float) ($m['amount'] ?? 0);
            if ($t !== '' && $a > 0) { $milestones[] = ['title' => $t, 'amount' => round($a, 2)]; }
        }
    }
    if ($milestones) {
        $sum = array_sum(array_column($milestones, 'amount'));
        if (abs($sum - $price) > 0.01) { $errors['milestones'] = 'Milestone amounts (' . fmt_money($sum) . ') must add up to your price (' . fmt_money($price) . ').'; }
    }
}
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }

$existing = db_row('SELECT id, status FROM job_applications WHERE job_id = ? AND freelancer_id = ?', [$jobId, $u['id']]);
if ($existing && $existing['status'] !== 'withdrawn') { json_fail('You have already applied to this job.', 409); }

db()->beginTransaction();
try {
    if ($existing) { // re-apply after withdrawing
        $appId = (int) $existing['id'];
        db_exec("UPDATE job_applications SET cover_letter = ?, proposed_rate = ?, estimated_duration = ?, portfolio_item_id = ?, agency_id = ?, status = 'pending', created_at = ?, updated_at = ? WHERE id = ?",
            [$cover, $price, $time, $pi ?: null, $agencyId, now(), now(), $appId]);
        db_exec('DELETE FROM application_milestones WHERE application_id = ?', [$appId]);
    } else {
        $appId = db_insert('INSERT INTO job_applications (job_id, freelancer_id, cover_letter, proposed_rate, estimated_duration, portfolio_item_id, agency_id, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
            [$jobId, $u['id'], $cover, $price, $time, $pi ?: null, $agencyId, 'pending', now()]);
    }
    foreach ($milestones as $i => $m) {
        db_exec('INSERT INTO application_milestones (application_id, title, amount, sort_order) VALUES (?,?,?,?)', [$appId, $m['title'], $m['amount'], $i + 1]);
    }
    db()->commit();
} catch (PDOException $e) {
    if (db()->inTransaction()) { db()->rollBack(); }
    if ($e->getCode() === '23000') { json_fail('You have already applied to this job.', 409); }
    throw $e;
}
db_exec("UPDATE job_invites SET status = 'applied', responded_at = ? WHERE job_id = ? AND freelancer_id = ? AND status = 'pending'", [now(), $jobId, $u['id']]);
notify((int) $job['client_id'], 'application', ($agencyId ? (string) db_val('SELECT name FROM agencies WHERE id = ?', [$agencyId]) . ' (agency)' : $u['name']) . ' applied to "' . $job['title'] . '".', 'pages/job-applications.php?job=' . $jobId);
json_ok('Proposal submitted.', ['id' => $appId, 'redirect' => url('pages/job-details.php?id=' . $jobId)]);
