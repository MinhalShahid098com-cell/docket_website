<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$t = db_row('SELECT * FROM skill_tests WHERE id = ? AND is_active = 1', [in_int('testId')]);
if (!$t) { json_fail('Test not found.', 404); }
if (db_val('SELECT 1 FROM skill_test_attempts WHERE test_id = ? AND user_id = ? AND passed = 1', [$t['id'], $u['id']])) { json_fail('You already passed this test.', 409); }
$att = db_row("SELECT * FROM skill_test_attempts WHERE test_id = ? AND user_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1", [$t['id'], $u['id']]);
if ($att && time() > strtotime($att['started_at'] . ' UTC') + (int) $t['time_limit_minutes'] * 60 + 30) {   // old unfinished attempt timed out
    db_exec("UPDATE skill_test_attempts SET status = 'expired', score_percent = 0, finished_at = ? WHERE id = ?", [now(), $att['id']]); $att = null;
}
if (!$att) {
    $last = db_row("SELECT finished_at FROM skill_test_attempts WHERE test_id = ? AND user_id = ? AND status <> 'in_progress' ORDER BY id DESC LIMIT 1", [$t['id'], $u['id']]);
    if ($last) { $until = strtotime($last['finished_at'] . ' UTC') + (int) $t['cooldown_days'] * 86400; if ($until > time()) { json_fail('You can retake this test on ' . gmdate('M j, Y', $until) . '.', 409); } }
    $ids = array_column(db_all('SELECT id FROM skill_test_questions WHERE test_id = ?', [$t['id']]), 'id');
    if (count($ids) < 1) { json_fail('This test has no questions yet.', 409); }
    shuffle($ids);
    $aid = db_insert("INSERT INTO skill_test_attempts (test_id, user_id, question_ids, status, started_at) VALUES (?,?,?,'in_progress',?)", [$t['id'], $u['id'], json_encode(array_map('intval', $ids)), now()]);
    $att = db_row('SELECT * FROM skill_test_attempts WHERE id = ?', [$aid]);
}
$qs = [];
foreach (json_decode($att['question_ids'], true) as $qid) {
    $q = db_row('SELECT id, question, options FROM skill_test_questions WHERE id = ?', [$qid]);
    if ($q) { $qs[] = ['id' => (int) $q['id'], 'question' => $q['question'], 'options' => json_decode($q['options'], true)]; }   // never send correct_index
}
$deadline = strtotime($att['started_at'] . ' UTC') + (int) $t['time_limit_minutes'] * 60;
json_ok('OK', ['attemptId' => (int) $att['id'], 'test' => ['id' => (int) $t['id'], 'title' => $t['title'], 'passPercent' => (int) $t['pass_percent'], 'timeLimit' => (int) $t['time_limit_minutes']],
    'questions' => $qs, 'secondsLeft' => max(0, $deadline - time())]);
