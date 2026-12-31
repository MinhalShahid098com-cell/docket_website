<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$pdo = db(); $pdo->beginTransaction();
try {
    $att = db_row('SELECT * FROM skill_test_attempts WHERE id = ? AND user_id = ? FOR UPDATE', [in_int('attemptId'), $u['id']]);
    if (!$att) { $pdo->rollBack(); json_fail('Attempt not found.', 404); }
    if ($att['status'] !== 'in_progress') { $pdo->rollBack(); json_fail('This attempt was already submitted.', 409); }
    $t = db_row('SELECT * FROM skill_tests WHERE id = ?', [$att['test_id']]);
    $answers = in('answers', []); if (!is_array($answers)) { $answers = []; }
    $expired = time() > strtotime($att['started_at'] . ' UTC') + (int) $t['time_limit_minutes'] * 60 + 30;
    $ids = json_decode($att['question_ids'], true) ?: []; $correct = 0;
    foreach ($ids as $qid) {
        $q = db_row('SELECT correct_index FROM skill_test_questions WHERE id = ?', [$qid]);
        $given = $answers[(string) $qid] ?? null;
        $valid = is_int($given) || (is_string($given) && ctype_digit($given));          // junk like "zzz" or arrays never count (and never become 0)
        if ($q && $valid && (int) $given === (int) $q['correct_index']) { $correct++; }
    }
    $score = $ids ? (int) floor($correct / count($ids) * 100) : 0;
    if ($expired) { $score = 0; }
    $passed = !$expired && $score >= (int) $t['pass_percent'];
    db_exec('UPDATE skill_test_attempts SET status = ?, score_percent = ?, passed = ?, finished_at = ? WHERE id = ?', [$expired ? 'expired' : 'finished', $score, $passed ? 1 : 0, now(), $att['id']]);
    $pdo->commit();
} catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
if ($passed) { notify((int) $u['id'], 'skill_test', 'You passed "' . $t['title'] . '" with ' . $score . '%. A verified-skill badge now shows on your profile.', 'pages/skill-tests.php'); }
$cool = gmdate('M j, Y', time() + (int) $t['cooldown_days'] * 86400);
json_ok($expired ? 'Time ran out — this attempt did not count.' : ($passed ? 'Passed! ' . $score . '%' : 'Not passed this time (' . $score . '%).'),
    ['passed' => $passed, 'score' => $score, 'correct' => $correct, 'total' => count($ids), 'passPercent' => (int) $t['pass_percent'], 'expired' => $expired, 'retakeOn' => $passed ? null : $cool]);
