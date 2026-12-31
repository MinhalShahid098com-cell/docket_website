<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
$uid = (int) $u['id'];
if ($u['role'] === 'client') {
    $rows = db_all("SELECT t.*, m.id AS mid, j.title AS job_title, m.title AS milestone_title, m.status AS milestone_status
        FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id JOIN jobs j ON j.id = c.job_id
        LEFT JOIN transactions t ON t.milestone_id = m.id AND t.type = 'escrow_fund'
        WHERE c.client_id = ? AND m.status IN ('funded','in_progress','submitted','revision_requested','approved','released') ORDER BY COALESCE(t.created_at, m.funded_at) DESC", [$uid]);
    $hourly = db_all("SELECT t.id, t.amount, t.decided_at, t.week_start, t.minutes, j.title AS job_title FROM timesheets t JOIN contracts c ON c.id = t.contract_id JOIN jobs j ON j.id = c.job_id WHERE c.client_id = ? AND t.status = 'approved' ORDER BY t.decided_at DESC LIMIT 100", [$uid]);
    json_ok('OK', [
        'hourly' => array_map(fn($h) => ['id' => (int) $h['id'], 'job' => $h['job_title'], 'amount' => (float) $h['amount'], 'weekStart' => $h['week_start'], 'minutes' => (int) $h['minutes'], 'date' => iso($h['decided_at'])], $hourly),
        'role' => 'client', 'totalSpent' => client_spend($uid), 'referralBalance' => freelancer_wallet($uid)['available'],
        'inEscrow' => (float) db_val("SELECT COALESCE(SUM(m.amount),0) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE c.client_id = ? AND m.status IN ('funded','in_progress','submitted','revision_requested','approved')", [$uid]),
        'jobsPosted' => (int) db_val("SELECT COUNT(*) FROM jobs WHERE client_id = ? AND status <> 'draft'", [$uid]),
        'transactions' => array_map(fn($r) => ['job' => $r['job_title'], 'milestone' => $r['milestone_title'], 'milestoneId' => (int) $r['mid'], 'amount' => (float) ($r['gross'] ?? 0), 'status' => $r['milestone_status'], 'date' => iso($r['created_at'])], $rows),
    ]);
}
$w = freelancer_wallet($uid);
$tx = db_all("SELECT * FROM transactions WHERE user_id = ? AND type IN ('release','withdrawal','bonus') ORDER BY created_at DESC, id DESC LIMIT 100", [$uid]);
json_ok('OK', [
    'role' => 'freelancer', 'referralBonus' => $w['bonus'], 'available' => $w['available'], 'pending' => $w['pending'], 'totalEarnings' => $w['total_earnings'],
    'transactions' => array_map(fn($t) => ['type' => $t['type'], 'milestoneId' => (int) ($t['milestone_id'] ?? 0), 'gross' => (float) $t['gross'], 'fee' => (float) $t['fee'], 'net' => (float) $t['net'], 'note' => $t['note'], 'date' => iso($t['created_at'])], $tx),
]);
