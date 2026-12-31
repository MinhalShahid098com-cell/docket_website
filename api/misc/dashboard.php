<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
$uid = (int) $u['id'];

if ($u['role'] === 'client') {
    $stats = [
        'activeJobs'      => (int) db_val("SELECT COUNT(*) FROM jobs WHERE client_id = ? AND status IN ('open','in_progress')", [$uid]),
        'applications'    => (int) db_val("SELECT COUNT(*) FROM job_applications a JOIN jobs j ON j.id = a.job_id WHERE j.client_id = ? AND a.status <> 'withdrawn'", [$uid]),
        'newApplications' => (int) db_val("SELECT COUNT(*) FROM job_applications a JOIN jobs j ON j.id = a.job_id WHERE j.client_id = ? AND a.status = 'pending'", [$uid]),
        'activeContracts' => (int) db_val("SELECT COUNT(*) FROM contracts WHERE client_id = ? AND status = 'active'", [$uid]),
        'completedProjects' => (int) db_val("SELECT COUNT(*) FROM contracts WHERE client_id = ? AND status = 'completed'", [$uid]),
        'totalSpent'      => client_spend($uid),
        'inEscrow'        => (float) db_val("SELECT COALESCE(SUM(m.amount),0) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE c.client_id = ? AND m.status IN ('funded','in_progress','submitted','revision_requested','approved')", [$uid]),
        'timesheetsToReview' => (int) db_val("SELECT COUNT(*) FROM timesheets t JOIN contracts c ON c.id = t.contract_id WHERE c.client_id = ? AND t.status = 'submitted'", [$uid]),
        'awaitingReview'  => (int) db_val("SELECT COUNT(*) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE c.client_id = ? AND m.status = 'submitted'", [$uid]),
    ];
    $jobs = db_all(JOB_SELECT . " WHERE j.client_id = ? AND j.status <> 'removed' ORDER BY j.created_at DESC, j.id DESC LIMIT 6", [$uid]);
    $apps = db_all(APP_SELECT . " WHERE j.client_id = ? AND a.status = 'pending' ORDER BY a.created_at DESC LIMIT 5", [$uid]);
    json_ok('OK', ['role' => 'client', 'stats' => $stats, 'jobs' => shape_jobs($jobs, $u), 'applications' => array_map('shape_application', $apps), 'completion' => profile_completion($u)]);
}

$w = freelancer_wallet($uid);
$stats = [
    'available' => $w['available'], 'pending' => $w['pending'], 'totalEarnings' => $w['total_earnings'],
    'activeContracts' => (int) db_val("SELECT COUNT(*) FROM contracts c WHERE " . CONTRACT_FREELANCER_SQL . " AND c.status = 'active'", [$uid, $uid]),
    'hoursThisWeek' => round((int) db_val("SELECT COALESCE(SUM(minutes),0) FROM time_entries WHERE user_id = ? AND ended_at IS NOT NULL AND work_date >= ?", [$uid, week_start(gmdate('Y-m-d'))]) / 60, 1),
    'agencyInvites' => (int) db_val("SELECT COUNT(*) FROM agency_members WHERE user_id = ? AND status = 'invited'", [$uid]),
    'pendingApplications' => (int) db_val("SELECT COUNT(*) FROM job_applications WHERE freelancer_id = ? AND status IN ('pending','shortlisted')", [$uid]),
    'completedProjects' => completed_jobs_count($uid),
    'pendingInvites' => (int) db_val("SELECT COUNT(*) FROM job_invites i JOIN jobs j ON j.id = i.job_id WHERE i.freelancer_id = ? AND i.status = 'pending' AND j.status = 'open'", [$uid]),
    'milestonesDue' => (int) db_val("SELECT COUNT(*) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE " . CONTRACT_FREELANCER_SQL . " AND m.status IN ('funded','in_progress','revision_requested')", [$uid, $uid]),
];
// recommended: open jobs, jobs matching my skills first
$rec = db_all(JOB_SELECT . " WHERE j.status = 'open' AND j.client_id <> ?
    AND NOT EXISTS (SELECT 1 FROM job_applications a2 WHERE a2.job_id = j.id AND a2.freelancer_id = ? AND a2.status <> 'withdrawn')
    ORDER BY (SELECT COUNT(*) FROM job_skills js JOIN user_skills us ON us.skill_id = js.skill_id AND us.user_id = ? WHERE js.job_id = j.id) DESC, j.created_at DESC LIMIT 3", [$uid, $uid, $uid]);
$apps = db_all(APP_SELECT . ' WHERE a.freelancer_id = ? ORDER BY a.created_at DESC LIMIT 5', [$uid]);
json_ok('OK', ['role' => 'freelancer', 'stats' => $stats, 'recommended' => shape_jobs($rec, $u), 'applications' => array_map('shape_application', $apps), 'completion' => profile_completion($u)]);
