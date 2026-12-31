<?php
if (!defined('DOCKET')) { exit; }

/* ---------- Output / URL helpers ---------- */
function e($v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }

function redirect(string $path): void {
    $target = (preg_match('#^https?://#i', $path)) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/** Only allow same-site relative redirects after login. */
function safe_next(?string $next, string $fallback = 'pages/dashboard.php'): string {
    $next = (string) $next;
    if ($next === '' || preg_match('#^(https?:)?//#i', $next) || strpos($next, "\n") !== false || strpos($next, '\\') !== false) {
        return $fallback;
    }
    $next = ltrim($next, '/');
    $base = ltrim(base_url(), '/');
    if ($base !== '' && strpos($next, $base . '/') === 0) { $next = substr($next, strlen($base) + 1); }
    if (!preg_match('#^(pages|admin)/[A-Za-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&%\-\.]*)?$#', $next)) { return $fallback; }
    return $next;
}

/* ---------- Date / money ---------- */
function now(): string { return gmdate('Y-m-d H:i:s'); }

function fmt_money($n): string { return '$' . number_format((float) $n, 0); }

function time_ago(?string $dt): string {
    if (!$dt) { return '—'; }
    $s = time() - strtotime($dt . ' UTC');
    if ($s < 60)     { return 'just now'; }
    if ($s < 3600)   { return floor($s / 60) . 'm ago'; }
    if ($s < 86400)  { return floor($s / 3600) . 'h ago'; }
    if ($s < 604800) { return floor($s / 86400) . 'd ago'; }
    return gmdate('M j, Y', strtotime($dt . ' UTC'));
}

function iso(?string $dt): ?string { return $dt ? gmdate('Y-m-d\TH:i:s\Z', strtotime($dt . ' UTC')) : null; }

function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }

function slugify(string $s): string {
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s === '' ? 'item' : substr($s, 0, 80);
}

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $a = mb_substr($parts[0] ?? '', 0, 1);
    $b = mb_substr($parts[1] ?? '', 0, 1);
    return strtoupper($a . $b) ?: '?';
}

/* ---------- Settings (key/value table) ---------- */
function setting(string $key, $default = null) {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (db_all('SELECT `skey`, `svalue` FROM settings') as $r) { $cache[$r['skey']] = $r['svalue']; } }
        catch (Throwable $t) { $cache = []; }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function set_setting(string $key, string $value): void {
    db_exec('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
}

/* ---------- Fees ---------- */
function service_fee_rate(float $amount): float {
    if ($amount <= FEE_TIER_1_MAX) { return FEE_TIER_1; }
    if ($amount <= FEE_TIER_2_MAX) { return FEE_TIER_2; }
    return FEE_TIER_3;
}

/**
 * Sliding fee: tiers apply to the cumulative amount a freelancer has billed to ONE client.
 * $prior = already released to this client, $amount = the new release.
 */
function service_fee_for(float $prior, float $amount): float {
    $tiers = [[0, FEE_TIER_1_MAX, FEE_TIER_1], [FEE_TIER_1_MAX, FEE_TIER_2_MAX, FEE_TIER_2], [FEE_TIER_2_MAX, PHP_FLOAT_MAX, FEE_TIER_3]];
    $fee = 0.0; $start = $prior; $end = $prior + $amount;
    foreach ($tiers as [$lo, $hi, $rate]) {
        $seg = min($end, $hi) - max($start, $lo);
        if ($seg > 0) { $fee += $seg * $rate; }
    }
    return round($fee, 2);
}

/* ---------- Validation ---------- */
function clean_str($v, int $max = 255): string {
    $v = trim((string) $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}

function valid_email(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 190;
}

function valid_url(string $url): bool {
    return (bool) preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function password_problem(string $pw): ?string {
    if (mb_strlen($pw) < 8)   { return 'Password must be at least 8 characters.'; }
    if (mb_strlen($pw) > 200) { return 'Password is too long.'; }
    return null;
}

/* ---------- Notifications ---------- */
function notify(int $userId, string $type, string $body, string $link = ''): void {
    db_insert('INSERT INTO notifications (user_id, type, body, link, created_at) VALUES (?,?,?,?,?)',
        [$userId, $type, mb_substr($body, 0, 500), mb_substr($link, 0, 255), now()]);
}

/* ---------- Admin audit log ---------- */
function log_admin(string $action, string $targetType = '', ?int $targetId = null, string $details = ''): void {
    $u = currentUser();
    db_insert('INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip, created_at) VALUES (?,?,?,?,?,?,?)',
        [$u['id'] ?? null, $action, $targetType, $targetId, mb_substr($details, 0, 500), client_ip(), now()]);
}

/* ---------- Mail ---------- */
function send_mail(string $to, string $subject, string $body): bool {
    if (MAIL_DRIVER === 'mail') {
        $headers = 'From: ' . MAIL_FROM . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        return @mail($to, $subject, $body, $headers);
    }
    $line = '[' . now() . "] To: $to | Subject: $subject\n$body\n" . str_repeat('-', 60) . "\n";
    return @file_put_contents(ROOT_PATH . '/uploads/mail.log', $line, FILE_APPEND | LOCK_EX) !== false;
}

/* ---------- Pagination ---------- */
function paginate_params(int $default = 0): array {
    $per  = $default ?: PER_PAGE;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    return [$page, $per, ($page - 1) * $per];
}

/* ---------- Rate limiting (DB backed) ---------- */
function too_many_login_attempts(string $email): bool {
    $since = gmdate('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
    $email = mb_strtolower($email); $ip = client_ip();
    // 1) same account from the same address: LOGIN_MAX_ATTEMPTS failures
    $pair = (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at >= ? AND email = ? AND ip = ?', [$since, $email, $ip]);
    if ($pair >= LOGIN_MAX_ATTEMPTS) { return true; }
    // 2) same account from anywhere (distributed guessing): higher ceiling
    $acct = (int) db_val('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at >= ? AND email = ?', [$since, $email]);
    if ($acct >= LOGIN_MAX_ATTEMPTS * 4) { return true; }
    // 3) one address hammering many accounts (credential stuffing): much higher ceiling so shared networks are not locked out
    $byIp = (int) db_val("SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at >= ? AND ip = ? AND email <> 'register'", [$since, $ip]);
    return $byIp >= LOGIN_MAX_ATTEMPTS * 10;
}
function record_login_attempt(string $email, bool $ok): void {
    db_insert('INSERT INTO login_attempts (email, ip, success, created_at) VALUES (?,?,?,?)',
        [mb_strtolower($email), client_ip(), $ok ? 1 : 0, now()]);
    if ($ok) { db_exec('DELETE FROM login_attempts WHERE email = ? AND success = 0', [mb_strtolower($email)]); }
    if (random_int(1, 50) === 1) { db_exec('DELETE FROM login_attempts WHERE created_at < ?', [gmdate('Y-m-d H:i:s', time() - 86400)]); }
}

/* ---------- Skills (upsert by name, return ids) ---------- */
function skill_ids_from_names(array $names): array {
    $ids = [];
    $seen = [];
    foreach ($names as $n) {
        $n = clean_str($n, 60);
        if ($n === '') { continue; }
        $k = mb_strtolower($n);
        if (isset($seen[$k])) { continue; }
        $seen[$k] = true;
        $id = db_val('SELECT id FROM skills WHERE name = ?', [$n]);
        if (!$id) { $id = db_insert('INSERT INTO skills (name, slug) VALUES (?, ?)', [$n, slugify($n)]); }
        $ids[] = (int) $id;
        if (count($ids) >= 20) { break; }
    }
    return $ids;
}

function user_skill_names(int $userId): array {
    return array_column(db_all('SELECT s.name FROM user_skills us JOIN skills s ON s.id = us.skill_id WHERE us.user_id = ? ORDER BY s.name', [$userId]), 'name');
}
function job_skill_names(int $jobId): array {
    return array_column(db_all('SELECT s.name FROM job_skills js JOIN skills s ON s.id = js.skill_id WHERE js.job_id = ? ORDER BY s.name', [$jobId]), 'name');
}

/* ---------- Ratings (always computed from reviews) ---------- */
function rating_for(int $userId): array {
    $r = db_row('SELECT ROUND(AVG(rating),2) AS avg_rating, COUNT(*) AS cnt FROM reviews WHERE reviewee_id = ?', [$userId]);
    return ['rating' => $r && $r['cnt'] ? (float) $r['avg_rating'] : 0.0, 'count' => (int) ($r['cnt'] ?? 0)];
}

/* ---------- Wallet math (derived from milestones + transactions) ---------- */
function freelancer_wallet(int $userId): array {
    $held = (float) db_val("SELECT COALESCE(SUM(m.amount),0) FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id
        WHERE c.freelancer_id = ? AND m.status IN ('funded','in_progress','submitted','revision_requested','approved')", [$userId])
        + (float) db_val("SELECT COALESCE(SUM(t.amount),0) FROM timesheets t JOIN contracts c ON c.id = t.contract_id WHERE c.freelancer_id = ? AND c.agency_id IS NULL AND t.status = 'submitted'", [$userId]);
    $earned = (float) db_val("SELECT COALESCE(SUM(gross),0) FROM transactions WHERE user_id = ? AND type = 'release'", [$userId]);
    $net    = (float) db_val("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = ? AND type = 'release'", [$userId]);
    $bonus  = (float) db_val("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = ? AND type = 'bonus'", [$userId]);
    $out    = (float) db_val("SELECT COALESCE(SUM(net),0) FROM transactions WHERE user_id = ? AND type = 'withdrawal'", [$userId]);
    return ['available' => max(0, round($net + $bonus - $out, 2)), 'pending' => $held, 'total_earnings' => $earned, 'bonus' => $bonus];
}

function client_spend(int $userId): float {
    return (float) db_val("SELECT COALESCE(SUM(t.gross),0) FROM transactions t JOIN contracts c ON c.id = t.contract_id WHERE t.type='release' AND c.client_id = ?", [$userId]);
}

function completed_jobs_count(int $freelancerId): int {
    return (int) db_val("SELECT COUNT(*) FROM contracts WHERE freelancer_id = ? AND status = 'completed'", [$freelancerId]);
}
