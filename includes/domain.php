<?php
/** Shared domain helpers: shaping DB rows into the JSON the front-end expects. */
if (!defined('DOCKET')) { exit; }
require_once __DIR__ . '/upload.php';

/* ---------------------------------------------------------------- users */
function avatar_url(?string $path): ?string { return $path ? url('uploads/profiles/' . $path) : null; }

function user_mini(int $id): ?array {
    $r = db_row('SELECT u.id, u.name, u.role, u.avatar_path, u.id_verified, u.payment_verified, u.last_seen_at, u.pref_presence, up.title, up.company, up.logo_initials, up.location
                 FROM users u LEFT JOIN user_profiles up ON up.user_id = u.id WHERE u.id = ?', [$id]);
    if (!$r) { return null; }
    return [
        'id' => (int) $r['id'], 'name' => $r['name'], 'role' => $r['role'], 'avatar' => avatar_url($r['avatar_path']),
        'initials' => initials($r['name']), 'title' => $r['title'], 'company' => $r['company'],
        'logoInitials' => $r['logo_initials'] ?: initials((string) ($r['company'] ?: $r['name'])),
        'location' => $r['location'], 'idVerified' => (bool) $r['id_verified'], 'paymentVerified' => (bool) $r['payment_verified'],
        'presence' => presence_of($r['last_seen_at'], $r['pref_presence']),
    ];
}

function profile_completion(array $u): int {
    $p = db_row('SELECT * FROM user_profiles WHERE user_id = ?', [$u['id']]) ?: [];
    if ($u['role'] === 'freelancer') {
        $pts = 0;
        if (!empty($p['title'])) $pts++;
        if (!empty($p['bio']) && mb_strlen($p['bio']) > 10) $pts++;
        if (count(user_skill_names((int) $u['id'])) >= 3) $pts++;
        if (!empty($p['hourly_rate'])) $pts++;
        if (!empty($p['location'])) $pts++;
        if ((int) db_val('SELECT COUNT(*) FROM portfolio_items WHERE user_id = ?', [$u['id']]) > 0) $pts++;
        if ((int) $u['id_verified']) $pts++;
        return (int) round($pts / 7 * 100);
    }
    $pts = 0;
    foreach (['company', 'company_description', 'industry', 'location'] as $k) { if (!empty($p[$k])) $pts++; }
    if ((int) $u['payment_verified']) $pts++;
    return (int) round($pts / 5 * 100);
}

/** Full profile payload (own or public). */
function build_profile(int $id, ?array $viewer): ?array {
    $u = db_row('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$u || $u['status'] === 'suspended' && (!$viewer || $viewer['role'] !== 'admin') && (!$viewer || (int) $viewer['id'] !== $id)) { return null; }
    $p = db_row('SELECT * FROM user_profiles WHERE user_id = ?', [$id]) ?: [];
    $isOwn = $viewer && (int) $viewer['id'] === $id;
    $out = [
        'id' => $id, 'name' => $u['name'], 'role' => $u['role'], 'avatar' => avatar_url($u['avatar_path']), 'initials' => initials($u['name']),
        'emailVerified' => !empty($u['email_verified_at']), 'phoneVerified' => (bool) $u['phone_verified'],
        'idVerified' => (bool) $u['id_verified'], 'paymentVerified' => (bool) $u['payment_verified'],
        'memberSince' => iso($u['created_at']), 'isOwn' => $isOwn, 'status' => $u['status'],
        'presence' => presence_of($u['last_seen_at'], $u['pref_presence']),
    ];
    if ($isOwn) { $out['email'] = $u['email']; $out['prefs'] = ['email' => (bool) $u['pref_email'], 'jobs' => (bool) $u['pref_jobs'], 'messages' => (bool) $u['pref_messages'], 'presence' => (bool) $u['pref_presence']]; }

    if ($u['role'] === 'freelancer') {
        $r = rating_for($id);
        $edu = json_decode((string) ($p['education'] ?? '[]'), true);
        $out += [
            'title' => $p['title'] ?? '', 'bio' => $p['bio'] ?? '', 'hourlyRate' => isset($p['hourly_rate']) ? (float) $p['hourly_rate'] : null,
            'experienceLevel' => $p['experience_level'] ?? 'Intermediate', 'location' => $p['location'] ?? '',
            'availability' => $p['availability'] ?? '', 'languages' => array_values(array_filter(array_map('trim', explode(',', (string) ($p['languages'] ?? ''))))),
            'responseTime' => $p['response_time'] ?? '', 'certifications' => array_values(array_filter(array_map('trim', explode(',', (string) ($p['certifications'] ?? ''))))),
            'education' => is_array($edu) ? $edu : [], 'skills' => user_skill_names($id),
            'rating' => $r['rating'], 'reviewCount' => $r['count'], 'completedJobs' => completed_jobs_count($id),
            'level' => ($lv = freelancer_level($id, $u))['label'], 'levelKey' => $lv['key'], 'badges' => $lv['badges'],
        ];
        $out['tests'] = passed_tests($id);
        if ($ag = user_agency($id)) { $out['agency'] = ['id' => (int) $ag['id'], 'name' => $ag['name'], 'role' => $ag['my_role']]; }
        $w = freelancer_wallet($id);
        $out['totalEarnings'] = $isOwn || ($viewer && $viewer['role'] === 'admin') ? $w['total_earnings'] : null;
        $out['portfolio'] = portfolio_for($id);
        $out['reviews'] = reviews_for($id);
    } elseif ($u['role'] === 'client') {
        $out += [
            'company' => $p['company'] ?? '', 'logoInitials' => $p['logo_initials'] ?: initials((string) (($p['company'] ?? '') ?: $u['name'])),
            'industry' => $p['industry'] ?? '', 'description' => $p['company_description'] ?? '', 'location' => $p['location'] ?? '',
            'website' => $p['website'] ?? '', 'hiringPreference' => $p['hiring_preference'] ?? '',
            'jobsPosted' => (int) db_val("SELECT COUNT(*) FROM jobs WHERE client_id = ? AND status <> 'draft'", [$id]),
            'amountSpent' => client_spend($id), 'reviews' => reviews_for($id),
        ];
        $r = rating_for($id); $out['rating'] = $r['rating']; $out['reviewCount'] = $r['count'];
    }
    $out['completion'] = profile_completion($u);
    if ($viewer) {
        $out['saved'] = (bool) db_val('SELECT 1 FROM saved_freelancers WHERE user_id = ? AND freelancer_id = ?', [$viewer['id'], $id]);
    }
    return $out;
}

function portfolio_for(int $userId): array {
    $rows = db_all('SELECT pi.*, f.stored_name, f.folder FROM portfolio_items pi LEFT JOIN files f ON f.id = pi.file_id WHERE pi.user_id = ? ORDER BY pi.id DESC', [$userId]);
    return array_map(fn($r) => [
        'id' => (int) $r['id'], 'title' => $r['title'], 'description' => $r['description'], 'projectUrl' => $r['project_url'],
        'image' => ($r['stored_name'] && $r['folder'] === 'portfolios') ? url('uploads/portfolios/' . $r['stored_name']) : null,
        'createdAt' => iso($r['created_at']),
    ], $rows);
}

function reviews_for(int $userId): array {
    $rows = db_all('SELECT r.*, u.name AS reviewer_name, u.avatar_path FROM reviews r JOIN users u ON u.id = r.reviewer_id WHERE r.reviewee_id = ? ORDER BY r.id DESC LIMIT 50', [$userId]);
    return array_map(fn($r) => [
        'id' => (int) $r['id'], 'reviewerId' => (int) $r['reviewer_id'], 'reviewer' => $r['reviewer_name'], 'rating' => (float) $r['rating'],
        'reply' => $r['reply'], 'repliedAt' => iso($r['replied_at']),
        'ratings' => ['communication' => (int) $r['rating_communication'], 'quality' => (int) $r['rating_quality'], 'timeliness' => (int) $r['rating_timeliness'], 'professionalism' => (int) $r['rating_professionalism']],
        'comment' => $r['comment'], 'createdAt' => iso($r['created_at']),
    ], $rows);
}

/* ----------------------------------------------------------------- jobs */
const JOB_SELECT = "SELECT j.*, cat.name AS category_name, u.name AS client_name, u.payment_verified AS client_pay_verified, u.avatar_path AS client_avatar,
        up.company, up.logo_initials, up.location AS client_location,
        (SELECT COUNT(*) FROM job_applications a WHERE a.job_id = j.id AND a.status <> 'withdrawn') AS proposals_count
    FROM jobs j JOIN users u ON u.id = j.client_id LEFT JOIN user_profiles up ON up.user_id = u.id LEFT JOIN categories cat ON cat.id = j.category_id";

function shape_jobs(array $rows, ?array $viewer, bool $detail = false): array {
    if (!$rows) { return []; }
    $ids = array_map(fn($r) => (int) $r['id'], $rows);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $skills = [];
    foreach (db_all("SELECT js.job_id, s.name FROM job_skills js JOIN skills s ON s.id = js.skill_id WHERE js.job_id IN ($in) ORDER BY s.name", $ids) as $r) { $skills[$r['job_id']][] = $r['name']; }
    $saved = [];
    if ($viewer) {
        foreach (db_all("SELECT job_id FROM saved_jobs WHERE user_id = ? AND job_id IN ($in)", array_merge([$viewer['id']], $ids)) as $r) { $saved[(int) $r['job_id']] = true; }
    }
    $out = [];
    foreach ($rows as $r) {
        $jid = (int) $r['id'];
        $job = [
            'id' => $jid, 'title' => $r['title'], 'description' => $r['description'], 'category' => $r['category_name'], 'categoryId' => $r['category_id'] ? (int) $r['category_id'] : null,
            'subcategory' => $r['subcategory'], 'budgetType' => $r['budget_type'], 'budgetMin' => (float) $r['budget_min'], 'budget' => (float) $r['budget_max'],
            'durationEstimate' => $r['duration_estimate'], 'experienceLevel' => $r['experience_level'], 'deadline' => $r['deadline'],
            'locationType' => $r['location_type'], 'numFreelancers' => (int) $r['num_freelancers'], 'urgency' => $r['urgency'], 'nda' => (bool) $r['nda'],
            'featured' => (bool) $r['featured'], 'isFlagged' => (bool) $r['is_flagged'], 'status' => $r['status'], 'proposalsCount' => (int) $r['proposals_count'],
            'createdAt' => iso($r['created_at']), 'clientId' => (int) $r['client_id'], 'skills' => $skills[$jid] ?? [],
            'saved' => isset($saved[$jid]),
            'client' => [
                'id' => (int) $r['client_id'], 'name' => $r['client_name'], 'company' => $r['company'] ?: $r['client_name'],
                'logoInitials' => $r['logo_initials'] ?: initials((string) ($r['company'] ?: $r['client_name'])),
                'location' => $r['client_location'], 'paymentVerified' => (bool) $r['client_pay_verified'],
            ],
        ];
        if ($detail) {
            $job['client']['jobsPosted'] = (int) db_val("SELECT COUNT(*) FROM jobs WHERE client_id = ? AND status <> 'draft'", [$r['client_id']]);
            $job['client']['amountSpent'] = client_spend((int) $r['client_id']);
            $job['attachments'] = array_map(fn($f) => ['id' => (int) $f['id'], 'name' => $f['original_name'], 'url' => url('download.php?id=' . $f['id']), 'size' => (int) $f['size_bytes']],
                db_all("SELECT id, original_name, size_bytes FROM files WHERE related_type = 'job' AND related_id = ? ORDER BY id", [$jid]));
            if ($viewer && $viewer['role'] === 'freelancer') {
                $a = db_row('SELECT id, status, created_at FROM job_applications WHERE job_id = ? AND freelancer_id = ?', [$jid, $viewer['id']]);
                $job['myApplication'] = $a ? ['id' => (int) $a['id'], 'status' => $a['status'], 'createdAt' => iso($a['created_at'])] : null;
            }
        }
        $out[] = $job;
    }
    return $out;
}

function fetch_job(int $id, ?array $viewer): ?array {
    $r = db_row(JOB_SELECT . ' WHERE j.id = ?', [$id]);
    if (!$r) { return null; }
    $s = shape_jobs([$r], $viewer, true);
    return $s[0] ?? null;
}

/** May this viewer see the job at all? */
function can_view_job(array $job, ?array $viewer): bool {
    if (!$viewer) { return false; }
    if ($viewer['role'] === 'admin' || (int) $viewer['id'] === (int) $job['clientId']) { return true; }
    if ($job['status'] === 'open') { return true; }
    if (in_array($job['status'], ['draft', 'pending', 'removed'], true)) { return false; }
    // closed / in_progress / completed: visible to people who applied or work on it
    return (bool) db_val('SELECT 1 FROM job_applications WHERE job_id = ? AND freelancer_id = ? LIMIT 1', [$job['id'], $viewer['id']]);
}

/* --------------------------------------------------------- applications */
function shape_application(array $a): array {
    $ms = db_all('SELECT title, amount FROM application_milestones WHERE application_id = ? ORDER BY sort_order, id', [$a['id']]);
    $pi = $a['portfolio_item_id'] ? db_row('SELECT id, title FROM portfolio_items WHERE id = ?', [$a['portfolio_item_id']]) : null;
    $f = db_row('SELECT u.id, u.name, u.avatar_path, u.id_verified, up.title, up.hourly_rate, up.location FROM users u LEFT JOIN user_profiles up ON up.user_id = u.id WHERE u.id = ?', [$a['freelancer_id']]);
    $ag = !empty($a['agency_id']) ? db_row("SELECT id, name, (SELECT COUNT(*) FROM agency_members m WHERE m.agency_id = agencies.id AND m.status = 'active') AS members FROM agencies WHERE id = ?", [$a['agency_id']]) : null;
    $rt = rating_for((int) $a['freelancer_id']);
    return [
        'id' => (int) $a['id'], 'jobId' => (int) $a['job_id'], 'jobTitle' => $a['job_title'] ?? null, 'jobStatus' => $a['job_status'] ?? null,
        'jobBudgetType' => $a['job_budget_type'] ?? null,
        'freelancerId' => (int) $a['freelancer_id'],
        'freelancer' => $f ? [
            'id' => (int) $f['id'], 'name' => $f['name'], 'initials' => initials($f['name']), 'avatar' => avatar_url($f['avatar_path']),
            'title' => $f['title'], 'idVerified' => (bool) $f['id_verified'], 'rating' => $rt['rating'], 'reviewCount' => $rt['count'],
            'completedJobs' => completed_jobs_count((int) $f['id']), 'skills' => array_slice(user_skill_names((int) $f['id']), 0, 4),
            'level' => freelancer_level((int) $f['id'])['label'], 'levelKey' => freelancer_level((int) $f['id'])['key'],
        ] : null,
        'agency' => $ag ? ['id' => (int) $ag['id'], 'name' => $ag['name'], 'members' => (int) $ag['members']] : null,
        'coverLetter' => $a['cover_letter'], 'price' => (float) $a['proposed_rate'], 'deliveryTime' => $a['estimated_duration'],
        'status' => $a['status'], 'milestones' => array_map(fn($m) => ['title' => $m['title'], 'amount' => (float) $m['amount']], $ms),
        'portfolioItem' => $pi ? ['id' => (int) $pi['id'], 'title' => $pi['title']] : null,
        'createdAt' => iso($a['created_at']),
    ];
}

const APP_SELECT = "SELECT a.*, j.title AS job_title, j.status AS job_status, j.budget_type AS job_budget_type, j.client_id AS job_client_id
                    FROM job_applications a JOIN jobs j ON j.id = a.job_id";

/* ------------------------------------------------------------ contracts */
function shape_milestone(array $m): array {
    $file = null;
    if (!empty($m['submission_file_id'])) {
        $f = db_row('SELECT id, original_name FROM files WHERE id = ?', [$m['submission_file_id']]);
        if ($f) { $file = ['id' => (int) $f['id'], 'name' => $f['original_name'], 'url' => url('download.php?id=' . $f['id'])]; }
    }
    return [
        'id' => (int) $m['id'], 'contractId' => (int) $m['contract_id'], 'title' => $m['title'], 'description' => $m['description'], 'amount' => (float) $m['amount'],
        'dueDate' => $m['due_date'], 'status' => $m['status'], 'submissionNote' => $m['submission_note'], 'submissionFile' => $file,
        'fundedAt' => iso($m['funded_at'] ?? null), 'submittedAt' => iso($m['submitted_at']), 'approvedAt' => iso($m['approved_at']), 'releasedAt' => iso($m['released_at']),
    ];
}

function fetch_contract(int $id, array $viewer): ?array {
    $c = db_row('SELECT c.*, j.title AS job_title, j.id AS jid FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.id = ?', [$id]);
    if (!$c) { return null; }
    if ($viewer['role'] !== 'admin' && (int) $c['client_id'] !== (int) $viewer['id'] && !is_freelancer_side($c, (int) $viewer['id'])) { return null; }
    $ms = db_all('SELECT * FROM contract_milestones WHERE contract_id = ? ORDER BY sort_order, id', [$id]);
    $released = 0; $held = 0;
    foreach ($ms as $m) {
        if ($m['status'] === 'released') { $released += (float) $m['amount']; }
        if (in_array($m['status'], ['funded', 'in_progress', 'submitted', 'revision_requested', 'approved'], true)) { $held += (float) $m['amount']; }
    }
    $active = array_filter($ms, fn($m) => $m['status'] !== 'cancelled');
    $allReleased = count($active) > 0 && count(array_filter($active, fn($m) => $m['status'] !== 'released')) === 0;
    $reviewed = (bool) db_val('SELECT 1 FROM reviews WHERE contract_id = ? AND reviewer_id = ?', [$id, $viewer['id']]);
    $changes = array_map(fn($r) => [
        'id' => (int) $r['id'], 'milestoneId' => (int) $r['milestone_id'], 'milestone' => $r['mtitle'], 'type' => $r['type'], 'reason' => $r['reason'],
        'oldDueDate' => $r['old_due_date'], 'newDueDate' => $r['new_due_date'], 'oldAmount' => $r['old_amount'] !== null ? (float) $r['old_amount'] : null,
        'newAmount' => $r['new_amount'] !== null ? (float) $r['new_amount'] : null, 'requestedBy' => (int) $r['requested_by'], 'requester' => $r['rname'],
        'mine' => (int) $r['requested_by'] === (int) $viewer['id'], 'createdAt' => iso($r['created_at']),
    ], db_all("SELECT r.*, m.title AS mtitle, u.name AS rname FROM contract_change_requests r JOIN contract_milestones m ON m.id = r.milestone_id JOIN users u ON u.id = r.requested_by
        WHERE r.contract_id = ? AND r.status = 'pending' ORDER BY r.id DESC", [$id]));
    $hourly = null;
    if ($c['type'] === 'hourly') {
        $sheets = db_all('SELECT * FROM timesheets WHERE contract_id = ? ORDER BY week_start DESC LIMIT 26', [$id]);
        $hourly = ['billed' => (float) db_val("SELECT COALESCE(SUM(amount),0) FROM timesheets WHERE contract_id = ? AND status = 'approved'", [$id]),
                   'awaiting' => (float) db_val("SELECT COALESCE(SUM(amount),0) FROM timesheets WHERE contract_id = ? AND status = 'submitted'", [$id]),
                   'minutesApproved' => (int) db_val("SELECT COALESCE(SUM(minutes),0) FROM timesheets WHERE contract_id = ? AND status = 'approved'", [$id]),
                   'timesheets' => array_map('shape_timesheet', $sheets)];
    }
    return [
        'hourly' => $hourly,
        'id' => (int) $c['id'], 'jobId' => (int) $c['job_id'], 'jobTitle' => $c['job_title'], 'clientId' => (int) $c['client_id'], 'freelancerId' => (int) $c['freelancer_id'],
        'client' => user_mini((int) $c['client_id']), 'freelancer' => user_mini((int) $c['freelancer_id']),
        'type' => $c['type'], 'totalAmount' => (float) $c['total_amount'], 'startDate' => $c['start_date'], 'endDate' => $c['end_date'], 'status' => $c['status'],
        'hourlyRate' => $c['hourly_rate'] !== null ? (float) $c['hourly_rate'] : null, 'weeklyLimit' => $c['weekly_limit'] !== null ? (int) $c['weekly_limit'] : null,
        'agency' => !empty($c['agency_id']) ? ['id' => (int) $c['agency_id'], 'name' => (string) db_val('SELECT name FROM agencies WHERE id = ?', [$c['agency_id']])] : null,
        'isOwnerSide' => (int) $c['freelancer_id'] === (int) $viewer['id'], 'isClient' => (int) $c['client_id'] === (int) $viewer['id'],
        'terms' => $c['terms'], 'deliverables' => array_values(array_filter(array_map('trim', explode("\n", (string) $c['deliverables'])))),
        'milestones' => array_map('shape_milestone', $ms), 'released' => $released, 'held' => $held, 'changeRequests' => $changes,
        'allReleased' => $allReleased, 'canReview' => $c['status'] === 'completed' && !$reviewed, 'reviewed' => $reviewed,
        'openDispute' => (int) db_val("SELECT id FROM disputes WHERE contract_id = ? AND status <> 'resolved' ORDER BY id DESC LIMIT 1", [$id]) ?: null,
        'createdAt' => iso($c['created_at']),
    ];
}

/** Loads a contract row only if the user is a party (or admin). */
function contract_row_for(int $id, array $u): ?array {
    $c = db_row('SELECT * FROM contracts WHERE id = ?', [$id]);
    if (!$c) { return null; }
    if ($u['role'] !== 'admin' && (int) $c['client_id'] !== (int) $u['id'] && !is_freelancer_side($c, (int) $u['id'])) { return null; }
    return $c;
}

/** Re-computes a contract's total and completion after milestone changes. */
function refresh_contract_totals(int $contractId): void {
    $total = (float) db_val("SELECT COALESCE(SUM(amount),0) FROM contract_milestones WHERE contract_id = ? AND status <> 'cancelled'", [$contractId]);
    db_exec('UPDATE contracts SET total_amount = ?, updated_at = ? WHERE id = ?', [$total, now(), $contractId]);
}

/* ------------------------------------------------------------ messaging */
function pair_key(int $a, int $b): string { return min($a, $b) . '-' . max($a, $b); }

function get_or_create_conversation(int $a, int $b, ?int $jobId = null): int {
    $key = pair_key($a, $b);
    $id = db_val('SELECT id FROM conversations WHERE pair_key = ?', [$key]);
    if ($id) { return (int) $id; }
    try {
        db()->beginTransaction();
        $id = db_insert('INSERT INTO conversations (job_id, created_by, pair_key, last_message_at, created_at) VALUES (?,?,?,?,?)', [$jobId, $a, $key, null, now()]);
        db_exec('INSERT INTO conversation_members (conversation_id, user_id, joined_at) VALUES (?,?,?),(?,?,?)', [$id, $a, now(), $id, $b, now()]);
        db()->commit();
        return $id;
    } catch (Throwable $t) {
        if (db()->inTransaction()) { db()->rollBack(); }
        $id = db_val('SELECT id FROM conversations WHERE pair_key = ?', [$key]);   // lost a race with a parallel request
        if ($id) { return (int) $id; }
        throw $t;
    }
}

function is_conversation_member(int $convId, int $userId): bool {
    return (bool) db_val('SELECT 1 FROM conversation_members WHERE conversation_id = ? AND user_id = ?', [$convId, $userId]);
}

function unread_messages_total(int $userId): int {
    return (int) db_val('SELECT COUNT(*) FROM messages m JOIN conversation_members cm ON cm.conversation_id = m.conversation_id AND cm.user_id = ?
        WHERE m.sender_id <> ? AND m.read_at IS NULL', [$userId, $userId]);
}

/* -------------------------------------------------------- notifications */
function unread_notifications_total(int $userId): int {
    return (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

/* --------------------------------------------------------- public stats */
function public_stats(): array {
    return [
        'freelancers' => (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'freelancer' AND status = 'active'"),
        'jobsCompleted' => (int) db_val("SELECT COUNT(*) FROM contracts WHERE status = 'completed'"),
        'paidOut' => (float) db_val("SELECT COALESCE(SUM(gross),0) FROM transactions WHERE type = 'release'"),
        'openJobs' => (int) db_val("SELECT COUNT(*) FROM jobs WHERE status = 'open'"),
    ];
}

/* --------------------------------------------------------- chat message */
function shape_message(array $m, int $viewerId): array {
    $att = null;
    if (!empty($m['file_id'])) {
        $f = db_row('SELECT id, original_name, mime, size_bytes FROM files WHERE id = ?', [$m['file_id']]);
        if ($f) { $att = ['id' => (int) $f['id'], 'name' => $f['original_name'], 'url' => url('download.php?id=' . $f['id']), 'size' => (int) $f['size_bytes'], 'isImage' => strpos($f['mime'], 'image/') === 0]; }
    }
    return ['id' => (int) $m['id'], 'mine' => (int) $m['sender_id'] === $viewerId, 'body' => $m['body'], 'attachment' => $att,
            'read' => !empty($m['read_at']), 'createdAt' => iso($m['created_at'])];
}

function shape_timesheet(array $t): array {
    return ['id' => (int) $t['id'], 'weekStart' => $t['week_start'], 'weekEnd' => week_end($t['week_start']), 'status' => $t['status'], 'minutes' => (int) $t['minutes'],
            'amount' => (float) $t['amount'], 'rate' => (float) $t['rate'], 'note' => $t['client_note'], 'submittedAt' => iso($t['submitted_at']), 'decidedAt' => iso($t['decided_at'])];
}
