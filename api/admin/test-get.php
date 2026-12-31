<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'GET', 'roles' => ['admin']]);
$t = db_row('SELECT * FROM skill_tests WHERE id = ?', [in_int('id')]);
if (!$t) { json_fail('Test not found.', 404); }
$qs = db_all('SELECT question, options, correct_index FROM skill_test_questions WHERE test_id = ? ORDER BY sort_order, id', [$t['id']]);
json_ok('OK', ['test' => ['id' => (int) $t['id'], 'title' => $t['title'], 'skill' => $t['skill_name'], 'description' => $t['description'], 'passPercent' => (int) $t['pass_percent'], 'timeLimit' => (int) $t['time_limit_minutes'], 'cooldownDays' => (int) $t['cooldown_days'],
    'questions' => array_map(fn($q) => ['question' => $q['question'], 'options' => json_decode($q['options'], true), 'correct' => (int) $q['correct_index']], $qs)]]);
