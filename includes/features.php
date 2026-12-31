<?php
/** Phase 1 helpers: freelancer levels & badges, job alerts, absolute URLs, generic pager. */
if (!defined('DOCKET')) { exit; }

/* ---------------------------------------------------------------- URLs */
function abs_url(string $path = ''): string {
    $scheme = docket_is_https() ? 'https' : 'http';
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return $scheme . '://' . $host . url($path);
}

/** "Rehan Kanwal" -> "Rehan K." (public pages never show full surnames). */
function public_name(string $name): string {
    $p = preg_split('/\s+/', trim($name));
    return count($p) > 1 ? $p[0] . ' ' . mb_strtoupper(mb_substr(end($p), 0, 1)) . '.' : $p[0];
}

/* ------------------------------------------------------ levels & badges */
/**
 * Computed from real activity — nothing is stored, so it can never go stale.
 * Levels: New → Rising Talent → Top Rated → Top Rated Plus.
 */
function freelancer_level(int $id, ?array $userRow = null): array {
    static $cache = [];
    if (isset($cache[$id])) { return $cache[$id]; }
    $s = db_row("SELECT
        (SELECT COUNT(*) FROM contracts WHERE freelancer_id = :a AND status = 'completed') AS done,
        (SELECT COALESCE(AVG(rating),0) FROM reviews WHERE reviewee_id = :b) AS avg_r,
        (SELECT COUNT(*) FROM reviews WHERE reviewee_id = :c) AS n_r,
        (SELECT COALESCE(SUM(gross),0) FROM transactions WHERE user_id = :d AND type = 'release') AS earned,
        (SELECT COUNT(*) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE c.freelancer_id = :e AND m.status = 'released' AND m.due_date IS NOT NULL) AS due_n,
        (SELECT COUNT(*) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id WHERE c.freelancer_id = :f AND m.status = 'released' AND m.due_date IS NOT NULL AND DATE(m.submitted_at) <= m.due_date) AS ontime_n",
        [':a' => $id, ':b' => $id, ':c' => $id, ':d' => $id, ':e' => $id, ':f' => $id]) ?: [];
    $u = $userRow ?: (db_row('SELECT id_verified, created_at FROM users WHERE id = ?', [$id]) ?: []);
    $done = (int) ($s['done'] ?? 0); $avg = (float) ($s['avg_r'] ?? 0); $n = (int) ($s['n_r'] ?? 0); $earned = (float) ($s['earned'] ?? 0);
    $dueN = (int) ($s['due_n'] ?? 0); $onN = (int) ($s['ontime_n'] ?? 0);

    if ($done >= 10 && $avg >= 4.8 && $n >= 5 && $earned >= 5000) { $key = 'plus'; $label = 'Top Rated Plus'; }
    elseif ($done >= 3 && $avg >= 4.5 && $n >= 2)                  { $key = 'top';  $label = 'Top Rated'; }
    elseif ($done >= 1)                                            { $key = 'rising'; $label = 'Rising Talent'; }
    else                                                           { $key = 'new';  $label = 'New'; }

    $badges = [];
    if (!empty($u['id_verified']))              { $badges[] = ['key' => 'id',      'label' => 'ID verified',     'desc' => 'Identity checked by Docket']; }
    if ($earned >= 10000)                       { $badges[] = ['key' => 'earn10k', 'label' => '$10k+ earned',    'desc' => 'Over $10,000 billed on Docket']; }
    elseif ($earned >= 1000)                    { $badges[] = ['key' => 'earn1k',  'label' => '$1k+ earned',     'desc' => 'Over $1,000 billed on Docket']; }
    if (db_val('SELECT 1 FROM skill_test_attempts WHERE user_id = ? AND passed = 1 LIMIT 1', [$id])) { $badges[] = ['key' => 'tested', 'label' => 'Skill-tested', 'desc' => 'Passed at least one Docket skill test']; }
    if ($dueN >= 3 && $onN / $dueN >= 0.9)      { $badges[] = ['key' => 'ontime',  'label' => 'Always on time',  'desc' => '90%+ of milestones delivered by the due date']; }
    if ($n >= 3 && $avg >= 4.9)                 { $badges[] = ['key' => 'perfect', 'label' => 'Near-perfect rating', 'desc' => 'Average rating of 4.9 or higher']; }
    if (!empty($u['created_at']) && strtotime($u['created_at'] . ' UTC') < time() - 365 * 86400) { $badges[] = ['key' => 'vet', 'label' => 'Member 1+ year', 'desc' => 'Active on Docket for over a year']; }

    return $cache[$id] = ['key' => $key, 'label' => $label, 'badges' => $badges, 'stats' => ['completed' => $done, 'rating' => round($avg, 2), 'reviews' => $n, 'earned' => $earned]];
}

/* ------------------------------------------------------------- job alerts */
/** Does an open job match a saved search? */
function job_matches_search(array $job, array $skills, array $s): bool {
    if (!empty($s['category_id']) && (int) $s['category_id'] !== (int) $job['category_id']) { return false; }
    if (!empty($s['budget_type']) && $s['budget_type'] !== $job['budget_type']) { return false; }
    if (!empty($s['experience']) && $s['experience'] !== $job['experience_level']) { return false; }
    if ($s['min_budget'] !== null && $s['min_budget'] !== '' && (float) $job['budget_max'] < (float) $s['min_budget']) { return false; }
    if ($s['max_budget'] !== null && $s['max_budget'] !== '' && (float) $job['budget_min'] > (float) $s['max_budget']) { return false; }
    if (!empty($s['skill']) && !in_array(mb_strtolower($s['skill']), array_map('mb_strtolower', $skills), true)) { return false; }
    if (!empty($s['q'])) {
        $hay = mb_strtolower($job['title'] . ' ' . $job['description'] . ' ' . implode(' ', $skills));
        foreach (preg_split('/\s+/', mb_strtolower(trim($s['q']))) as $word) { if ($word !== '' && mb_strpos($hay, $word) === false) { return false; } }
    }
    return true;
}

/** Called whenever a job becomes publicly visible. Returns number of alerts sent. */
function dispatch_job_alerts(int $jobId): int {
    $job = db_row("SELECT * FROM jobs WHERE id = ? AND status = 'open'", [$jobId]);
    if (!$job) { return 0; }
    $skills = job_skill_names($jobId);
    $searches = db_all("SELECT s.*, u.name AS uname, u.email, u.pref_jobs, u.pref_email FROM saved_searches s JOIN users u ON u.id = s.user_id
        WHERE s.alerts_enabled = 1 AND u.status = 'active' AND u.role = 'freelancer' AND u.id <> ? LIMIT 5000", [$job['client_id']]);
    $sent = 0; $notified = [];
    foreach ($searches as $s) {
        if (!job_matches_search($job, $skills, $s)) { continue; }
        if (db_val('SELECT 1 FROM saved_search_alerts WHERE search_id = ? AND job_id = ?', [$s['id'], $jobId])) { continue; }
        db_exec('INSERT IGNORE INTO saved_search_alerts (search_id, job_id, sent_at) VALUES (?,?,?)', [$s['id'], $jobId, now()]);
        db_exec('UPDATE saved_searches SET last_alert_at = ? WHERE id = ?', [now(), $s['id']]);
        if (isset($notified[$s['user_id']])) { continue; }          // one notification per person per job, even if several searches match
        $notified[$s['user_id']] = true;
        if ((int) $s['pref_jobs'] === 1) {
            notify((int) $s['user_id'], 'job_alert', 'New job matching "' . $s['name'] . '": ' . $job['title'], 'pages/job-details.php?id=' . $jobId);
            if ((int) $s['pref_email'] === 1) {
                send_mail($s['email'], 'New job: ' . $job['title'], "Hi " . explode(' ', $s['uname'])[0] . ",\n\nA new job matches your saved search \"" . $s['name'] . "\":\n\n" . $job['title']
                    . "\nBudget: " . fmt_money($job['budget_max']) . ($job['budget_type'] === 'hourly' ? '/hr' : '') . "\n\n" . abs_url('pages/job-details.php?id=' . $jobId) . "\n\nManage alerts: " . abs_url('pages/saved-searches.php') . "\n");
            }
            $sent++;
        }
    }
    return $sent;
}

/* ---------------------------------------------------------------- pager */
function pager_html(int $total, int $page, int $per, string $class = 'admin-pager'): string {
    $pages = max(1, (int) ceil($total / $per));
    if ($pages <= 1) { return ''; }
    $q = $_GET; $out = '<nav class="' . e($class) . '" aria-label="Pagination">';
    $link = function (int $p, string $label) use ($q) { $q['page'] = $p; return '<a href="?' . e(http_build_query($q)) . '">' . $label . '</a>'; };
    if ($page > 1) { $out .= $link($page - 1, '‹ Prev'); }
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) { $out .= $i === $page ? '<span class="cur">' . $i . '</span>' : $link($i, (string) $i); }
    if ($page < $pages) { $out .= $link($page + 1, 'Next ›'); }
    return $out . '</nav>';
}
