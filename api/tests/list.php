<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['freelancer']]);
$out = [];
foreach (db_all('SELECT t.*, (SELECT COUNT(*) FROM skill_test_questions q WHERE q.test_id = t.id) AS qn FROM skill_tests t WHERE t.is_active = 1 ORDER BY t.title') as $t) {
    $passed = db_row('SELECT score_percent, finished_at FROM skill_test_attempts WHERE test_id = ? AND user_id = ? AND passed = 1 ORDER BY id DESC LIMIT 1', [$t['id'], $u['id']]);
    $last = db_row("SELECT score_percent, finished_at FROM skill_test_attempts WHERE test_id = ? AND user_id = ? AND status <> 'in_progress' ORDER BY id DESC LIMIT 1", [$t['id'], $u['id']]);
    $prog = db_row("SELECT id, started_at FROM skill_test_attempts WHERE test_id = ? AND user_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1", [$t['id'], $u['id']]);
    $cool = null;
    if (!$passed && $last) { $until = strtotime($last['finished_at'] . ' UTC') + (int) $t['cooldown_days'] * 86400; if ($until > time()) { $cool = iso(gmdate('Y-m-d H:i:s', $until)); } }
    $out[] = ['id' => (int) $t['id'], 'title' => $t['title'], 'skill' => $t['skill_name'], 'description' => $t['description'], 'questions' => (int) $t['qn'], 'passPercent' => (int) $t['pass_percent'],
        'timeLimit' => (int) $t['time_limit_minutes'], 'passed' => $passed ? ['score' => (int) $passed['score_percent'], 'at' => iso($passed['finished_at'])] : null,
        'lastScore' => $last ? (int) $last['score_percent'] : null, 'retakeAt' => $cool, 'inProgress' => (bool) $prog];
}
json_ok('OK', ['tests' => $out]);
