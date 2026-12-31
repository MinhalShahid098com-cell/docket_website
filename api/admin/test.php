<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$action = in_str('action', 10); $id = in_int('id');
if ($action === 'toggle' || $action === 'delete') {
    $t = db_row('SELECT * FROM skill_tests WHERE id = ?', [$id]);
    if (!$t) { json_fail('Test not found.', 404); }
    if ($action === 'toggle') { db_exec('UPDATE skill_tests SET is_active = ? WHERE id = ?', [$t['is_active'] ? 0 : 1, $id]); log_admin('toggle_test', 'skill_test', $id, $t['title']); json_ok($t['is_active'] ? 'Test hidden from freelancers.' : 'Test is live.'); }
    db_exec('DELETE FROM skill_tests WHERE id = ?', [$id]); log_admin('delete_test', 'skill_test', $id, $t['title']); json_ok('Test deleted.');
}
if ($action !== 'save') { json_fail('Unknown action.', 422); }
$title = in_str('title', 120); $skill = in_str('skill', 60); $desc = in_str('description', 255);
$pass = in_int('passPercent', 70); $time = in_int('timeLimit', 15); $cool = in_int('cooldownDays', 7);
$errors = [];
if (mb_strlen($title) < 3) { $errors['title'] = 'Title required.'; }
if ($pass < 30 || $pass > 100) { $errors['passPercent'] = '30–100.'; }
if ($time < 1 || $time > 180) { $errors['timeLimit'] = '1–180 minutes.'; }
if ($cool < 0 || $cool > 90) { $errors['cooldownDays'] = '0–90 days.'; }
$qs = in('questions', []); if (is_string($qs)) { $qs = json_decode($qs, true) ?: []; }
$clean = [];
foreach ((array) $qs as $q) {
    if (!is_array($q)) { continue; }
    $text = clean_str($q['question'] ?? '', 500); $opts = array_values(array_filter(array_map(fn($o) => clean_str($o, 200), (array) ($q['options'] ?? [])), fn($o) => $o !== ''));
    $ci = (int) ($q['correct'] ?? -1);
    if ($text === '' || count($opts) < 2 || count($opts) > 6 || $ci < 0 || $ci >= count($opts)) { json_fail('Every question needs text, 2–6 options and a marked correct answer.', 422, ['questions' => 'Check question ' . (count($clean) + 1) . '.']); }
    $clean[] = [$text, $opts, $ci];
}
if (count($clean) < 3) { $errors['questions'] = 'Add at least 3 questions.'; }
if ($errors) { json_fail('Please fix the highlighted fields.', 422, $errors); }
if (db_val('SELECT 1 FROM skill_tests WHERE title = ? AND id <> ?', [$title, $id])) { json_fail('A test with that title exists.', 422, ['title' => 'Title already used.']); }
db()->beginTransaction();
if ($id) { db_exec('UPDATE skill_tests SET title = ?, skill_name = ?, description = ?, pass_percent = ?, time_limit_minutes = ?, cooldown_days = ? WHERE id = ?', [$title, $skill ?: null, $desc ?: null, $pass, $time, $cool, $id]); db_exec('DELETE FROM skill_test_questions WHERE test_id = ?', [$id]); }
else { $id = db_insert('INSERT INTO skill_tests (title, skill_name, description, pass_percent, time_limit_minutes, cooldown_days, is_active, created_at) VALUES (?,?,?,?,?,?,1,?)', [$title, $skill ?: null, $desc ?: null, $pass, $time, $cool, now()]); }
foreach ($clean as $i => [$text, $opts, $ci]) { db_insert('INSERT INTO skill_test_questions (test_id, question, options, correct_index, sort_order) VALUES (?,?,?,?,?)', [$id, $text, json_encode($opts, JSON_UNESCAPED_UNICODE), $ci, $i + 1]); }
db()->commit();
log_admin('save_test', 'skill_test', $id, $title);
json_ok('Test saved.', ['id' => $id]);
