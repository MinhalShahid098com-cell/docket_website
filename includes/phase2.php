<?php
/** Phase 2 helpers: weeks & timesheets, agency access + revenue split, referrals, presence, skill-test lookups. */
if (!defined('DOCKET')) { exit; }

/* ------------------------------------------------------------- weeks */
/** Monday (ISO week start, UTC) of the week containing $date (Y-m-d). */
function week_start(string $date): string {
    $d = new DateTimeImmutable($date, new DateTimeZone('UTC'));
    return $d->modify('-' . ((int) $d->format('N') - 1) . ' days')->format('Y-m-d');
}
function week_end(string $weekStart): string { return gmdate('Y-m-d', strtotime($weekStart . ' UTC') + 6 * 86400); }
function fmt_hours(int $minutes): string { return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60); }

/* ------------------------------------------------ agency / team access */
/** Is $uid on the freelancer side of this contract (the contract owner, or an active member of its agency)? */
function is_freelancer_side(array $c, int $uid): bool {
    if ((int) $c['freelancer_id'] === $uid) { return true; }
    if (empty($c['agency_id'])) { return false; }
    return (bool) db_val("SELECT 1 FROM agency_members WHERE agency_id = ? AND user_id = ? AND status = 'active'", [$c['agency_id'], $uid]);
}
/** Owner + active members (everyone who should hear about contract events). */
function freelancer_side_ids(array $c): array {
    $ids = [(int) $c['freelancer_id']];
    if (!empty($c['agency_id'])) {
        foreach (db_all("SELECT user_id FROM agency_members WHERE agency_id = ? AND status = 'active'", [$c['agency_id']]) as $r) { $ids[] = (int) $r['user_id']; }
    }
    return array_values(array_unique($ids));
}
function notify_freelancer_side(array $c, string $type, string $body, string $link = '', ?int $exceptUserId = null): void {
    foreach (freelancer_side_ids($c) as $id) { if ($id !== $exceptUserId) { notify($id, $type, $body, $link); } }
}
/** SQL fragment: contracts the user works on (own or via agency). Params: [uid, uid] */
const CONTRACT_FREELANCER_SQL = "(c.freelancer_id = ? OR (c.agency_id IS NOT NULL AND EXISTS (SELECT 1 FROM agency_members am WHERE am.agency_id = c.agency_id AND am.user_id = ? AND am.status = 'active')))";

/**
 * Writes the freelancer-side payout rows for a released amount. Without an agency that is one row for the
 * freelancer; with an agency each active member gets their share_percent of gross/fee/net and the owner the rest.
 */
function payout_split(array $c, float $gross, float $fee, float $net, ?int $milestoneId, ?int $timesheetId, string $note): void {
    $parts = [[(int) $c['freelancer_id'], 100.0]];
    if (!empty($c['agency_id'])) {
        $parts = []; $used = 0.0;
        foreach (db_all("SELECT user_id, share_percent FROM agency_members WHERE agency_id = ? AND status = 'active' AND role = 'member' AND share_percent > 0", [$c['agency_id']]) as $m) {
            $parts[] = [(int) $m['user_id'], (float) $m['share_percent']]; $used += (float) $m['share_percent'];
        }
        array_unshift($parts, [(int) $c['freelancer_id'], max(0.0, 100.0 - $used)]);
    }
    $gSum = $fSum = $nSum = 0.0; $last = count($parts) - 1;
    foreach ($parts as $i => [$uid, $pct]) {
        if ($i === $last) { $g = round($gross - $gSum, 2); $f = round($fee - $fSum, 2); $n = round($net - $nSum, 2); }   // remainder keeps totals exact
        else { $g = round($gross * $pct / 100, 2); $f = round($fee * $pct / 100, 2); $n = round($net * $pct / 100, 2); }
        $gSum += $g; $fSum += $f; $nSum += $n;
        if ($g <= 0 && $n <= 0) { continue; }
        db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, timesheet_id, type, gross, fee, net, note, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)",
            [$uid, $c['id'], $milestoneId, $timesheetId, 'release', $g, $f, $n, $note . ($uid !== (int) $c['freelancer_id'] || !empty($c['agency_id']) ? ' — ' . round($pct, 1) . '% share' : ''), now()]);
    }
}

/* ---------------------------------------------------------- referrals */
function referral_bonus_amount(): float { return max(0, (float) setting('referral_bonus', '10')); }
function new_referral_code(): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($try = 0; $try < 10; $try++) {
        $code = ''; for ($i = 0; $i < 8; $i++) { $code .= $alphabet[random_int(0, strlen($alphabet) - 1)]; }
        if (!db_val('SELECT 1 FROM users WHERE referral_code = ?', [$code])) { return $code; }
    }
    return strtoupper(bin2hex(random_bytes(4)));
}
/** Called after a payment involving $userId was released/approved. Pays the referrer once. */
function referral_try_reward(int $userId): void {
    $r = db_row("SELECT * FROM referrals WHERE referred_id = ? AND status = 'pending'", [$userId]);
    if (!$r) { return; }
    $amount = referral_bonus_amount();
    $referrer = db_row("SELECT id, name, status FROM users WHERE id = ?", [$r['referrer_id']]);
    $paid = (int) db_val("SELECT COUNT(*) FROM referrals WHERE referrer_id = ? AND status = 'rewarded'", [$r['referrer_id']]);
    if (!$referrer || $referrer['status'] !== 'active' || $amount <= 0 || $paid >= 50) {
        db_exec("UPDATE referrals SET status = 'rejected', reason = ? WHERE id = ?", [$paid >= 50 ? 'Reward limit reached' : 'Referrer not eligible', $r['id']]);
        return;
    }
    $name = (string) db_val('SELECT name FROM users WHERE id = ?', [$userId]);
    db()->beginTransaction();
    db_exec("UPDATE referrals SET status = 'rewarded', reward = ?, reason = 'First payment released', rewarded_at = ? WHERE id = ? AND status = 'pending'", [$amount, now(), $r['id']]);
    db_insert("INSERT INTO transactions (user_id, contract_id, milestone_id, type, gross, fee, net, note, created_at) VALUES (?,NULL,NULL,'bonus',?,0,?,?,?)",
        [$r['referrer_id'], $amount, $amount, 'Referral bonus: ' . $name . ' received their first payment', now()]);
    db()->commit();
    notify((int) $r['referrer_id'], 'referral', 'You earned a ' . fmt_money($amount) . ' referral bonus — ' . explode(' ', $name)[0] . ' got their first payment!', 'pages/referrals.php');
}

/* ------------------------------------------------------------ presence */
const PRESENCE_ONLINE_SECONDS = 120;
function touch_last_seen(array $u): void {
    static $done = false;
    if ($done) { return; }
    $done = true;
    $last = $u['last_seen_at'] ? strtotime($u['last_seen_at'] . ' UTC') : 0;
    if (time() - $last >= 45) { db_exec('UPDATE users SET last_seen_at = ? WHERE id = ?', [now(), $u['id']]); }
}
/** ['online'=>bool,'lastSeen'=>iso|null,'visible'=>bool] — nothing leaks when the person turned presence off. */
function presence_of(?string $lastSeen, $pref): array {
    if (!(int) $pref) { return ['visible' => false, 'online' => false, 'lastSeen' => null]; }
    $t = $lastSeen ? strtotime($lastSeen . ' UTC') : 0;
    return ['visible' => true, 'online' => $t > 0 && time() - $t <= PRESENCE_ONLINE_SECONDS, 'lastSeen' => $lastSeen ? iso($lastSeen) : null];
}

/* ---------------------------------------------------------- skill tests */
function passed_tests(int $userId): array {
    $rows = db_all("SELECT t.id, t.title, t.skill_name, MAX(a.score_percent) AS score, MAX(a.finished_at) AS at FROM skill_test_attempts a JOIN skill_tests t ON t.id = a.test_id
        WHERE a.user_id = ? AND a.passed = 1 GROUP BY t.id, t.title, t.skill_name ORDER BY at DESC", [$userId]);
    return array_map(fn($r) => ['id' => (int) $r['id'], 'title' => $r['title'], 'skill' => $r['skill_name'], 'score' => (int) $r['score'], 'passedAt' => iso($r['at'])], $rows);
}

/* -------------------------------------------------------------- agencies */
function user_agency(int $userId): ?array {
    return db_row("SELECT a.*, am.role AS my_role FROM agencies a JOIN agency_members am ON am.agency_id = a.id WHERE am.user_id = ? AND am.status = 'active' AND a.status = 'active' ORDER BY am.role = 'owner' DESC LIMIT 1", [$userId]);
}
function agency_active_share(int $agencyId, ?int $exceptUser = null): float {
    return (float) db_val("SELECT COALESCE(SUM(share_percent),0) FROM agency_members WHERE agency_id = ? AND role = 'member' AND status IN ('active','invited') AND user_id <> ?", [$agencyId, $exceptUser ?? 0]);
}

/* ------------------------------------------------------- time tracking */
/** Minutes already logged (finished entries) for a contract in a week. */
function week_minutes(int $contractId, string $weekStart, int $exceptEntry = 0): int {
    return (int) db_val('SELECT COALESCE(SUM(minutes),0) FROM time_entries WHERE contract_id = ? AND work_date BETWEEN ? AND ? AND ended_at IS NOT NULL AND id <> ?',
        [$contractId, $weekStart, week_end($weekStart), $exceptEntry]);
}
function timesheet_for(int $contractId, string $weekStart): ?array {
    return db_row('SELECT * FROM timesheets WHERE contract_id = ? AND week_start = ?', [$contractId, $weekStart]);
}
function sheet_editable(?array $sheet): bool { return !$sheet || in_array($sheet['status'], ['open', 'rejected'], true); }

/** Finish a running timer using SERVER time (never client time). Returns minutes saved (0 = discarded). */
function stop_entry(array $e): int {
    $sec = max(0, time() - strtotime($e['started_at'] . ' UTC'));
    $min = min(720, max(1, (int) round($sec / 60)));                       // a single run is capped at 12 h
    $limit = db_val('SELECT weekly_limit FROM contracts WHERE id = ?', [$e['contract_id']]);
    if ($limit) { $min = max(0, min($min, (int) $limit * 60 - week_minutes((int) $e['contract_id'], week_start($e['work_date']), (int) $e['id']))); }
    if ($min <= 0) { db_exec('DELETE FROM time_entries WHERE id = ?', [$e['id']]); return 0; }
    db_exec('UPDATE time_entries SET minutes = ?, ended_at = ? WHERE id = ?', [$min, now(), $e['id']]);
    return $min;
}
function close_running_timers(int $contractId): void {
    foreach (db_all('SELECT * FROM time_entries WHERE contract_id = ? AND ended_at IS NULL', [$contractId]) as $e) { stop_entry($e); }
}

/** Loads an hourly contract the user may access; $side 'freelancer' | 'client' | 'any'. Fails with JSON otherwise. */
function load_time_contract(array $u, int $contractId, string $side = 'any'): array {
    $c = db_row('SELECT c.*, j.title AS job_title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE c.id = ?', [$contractId]);
    if (!$c) { json_fail('Contract not found.', 404); }
    $isClient = (int) $c['client_id'] === (int) $u['id'];
    $isFree = is_freelancer_side($c, (int) $u['id']);
    $isAdmin = $u['role'] === 'admin';
    if (!$isClient && !$isFree && !$isAdmin) { json_fail('Contract not found.', 404); }
    if ($side === 'freelancer' && !$isFree) { json_fail('Only the freelancer side can do that.', 403); }
    if ($side === 'client' && !$isClient) { json_fail('Only the client can do that.', 403); }
    if ($c['type'] !== 'hourly') { json_fail('This is a fixed-price contract. Time tracking is only for hourly contracts.', 409); }
    $c['_client'] = $isClient; $c['_free'] = $isFree;
    return $c;
}
