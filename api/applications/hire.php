<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['client']]);

$id = in_int('id');
$pdo = db();
$pdo->beginTransaction();
try {
    $a = db_row('SELECT * FROM job_applications WHERE id = ? FOR UPDATE', [$id]);
    $job = $a ? db_row('SELECT * FROM jobs WHERE id = ? FOR UPDATE', [$a['job_id']]) : null;
    if (!$a || !$job || (int) $job['client_id'] !== (int) $u['id']) { $pdo->rollBack(); json_fail('Application not found.', 404); }
    if (!in_array($a['status'], ['pending', 'shortlisted'], true)) { $pdo->rollBack(); json_fail('This application can no longer be hired.', 409); }
    if ($job['status'] !== 'open') { $pdo->rollBack(); json_fail('This job is not open for hiring.', 409); }
    $fl = db_row("SELECT id, name FROM users WHERE id = ? AND status = 'active'", [$a['freelancer_id']]);
    if (!$fl) { $pdo->rollBack(); json_fail('This freelancer is no longer available.', 409); }

    // milestones from the proposal, or one milestone for the whole amount
    $hourly = $job['budget_type'] === 'hourly';
    $ms = $hourly ? [] : db_all('SELECT title, amount FROM application_milestones WHERE application_id = ? ORDER BY sort_order, id', [$id]);
    if (!$ms && !$hourly) { $ms = [['title' => $job['title'], 'amount' => $a['proposed_rate']]]; }
    $total = array_sum(array_map(fn($m) => (float) $m['amount'], $ms));
    $weekly = $hourly ? in_int('weeklyLimit') : 0;
    if ($weekly < 0 || $weekly > 80) { $pdo->rollBack(); json_fail('Weekly hour limit must be between 1 and 80.', 422, ['weeklyLimit' => 'Enter 1–80 hours, or leave blank.']); }
    $agencyId = (!empty($a['agency_id']) && db_val("SELECT 1 FROM agencies WHERE id = ? AND status = 'active'", [$a['agency_id']])) ? (int) $a['agency_id'] : null;
    $terms = in_text('terms', 3000);
    if ($terms === '') {
        $terms = $hourly ? 'Standard Docket hourly contract. Hours are tracked on Docket and billed weekly after the client approves the timesheet.'
            : 'Standard Docket fixed-price contract. Funds are held until each milestone is approved.';
    }
    $deliverables = in_text('deliverables', 2000);

    $cid = db_insert('INSERT INTO contracts (job_id, application_id, client_id, freelancer_id, type, total_amount, hourly_rate, weekly_limit, agency_id, start_date, status, terms, deliverables, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$job['id'], $id, $u['id'], $a['freelancer_id'], $job['budget_type'], $total, $hourly ? $a['proposed_rate'] : null, $weekly ?: null, $agencyId, gmdate('Y-m-d'), 'active', $terms, $deliverables ?: null, now()]);
    $due = $job['deadline'] ?: gmdate('Y-m-d', time() + 14 * 86400);
    foreach ($ms as $i => $m) {
        db_exec('INSERT INTO contract_milestones (contract_id, title, amount, due_date, status, sort_order, created_at) VALUES (?,?,?,?,?,?,?)',
            [$cid, $m['title'], $m['amount'], $due, 'pending', $i + 1, now()]);
    }
    db_exec("UPDATE job_applications SET status = 'accepted', updated_at = ? WHERE id = ?", [now(), $id]);

    $hired = (int) db_val("SELECT COUNT(*) FROM contracts WHERE job_id = ? AND status <> 'cancelled'", [$job['id']]);
    $rejected = [];
    if ($hired >= (int) $job['num_freelancers']) {
        db_exec("UPDATE jobs SET status = 'in_progress', updated_at = ? WHERE id = ?", [now(), $job['id']]);
        $rejected = db_all("SELECT freelancer_id FROM job_applications WHERE job_id = ? AND id <> ? AND status IN ('pending','shortlisted')", [$job['id'], $id]);
        db_exec("UPDATE job_applications SET status = 'rejected', updated_at = ? WHERE job_id = ? AND id <> ? AND status IN ('pending','shortlisted')", [now(), $job['id'], $id]);
    }
    $pdo->commit();
} catch (Throwable $t) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    throw $t;
}
$cRow = db_row('SELECT * FROM contracts WHERE id = ?', [$cid]);
notify((int) $a['freelancer_id'], 'application_accepted', $u['name'] . ' hired ' . ($agencyId ? 'your agency' : 'you') . ' for "' . $job['title'] . '".', 'pages/contract-details.php?id=' . $cid);
notify_freelancer_side($cRow, 'contract_created', 'A contract was created for "' . $job['title'] . '" — ' . ($hourly ? fmt_money($a['proposed_rate']) . '/hr' : fmt_money($total)) . '.', 'pages/contract-details.php?id=' . $cid);
foreach ($rejected as $r) { notify((int) $r['freelancer_id'], 'application_rejected', 'Your application for "' . $job['title'] . '" was not selected.', 'pages/applications.php'); }
json_ok('Freelancer hired. Contract created.', ['contractId' => $cid, 'redirect' => url('pages/contract-details.php?id=' . $cid)]);
