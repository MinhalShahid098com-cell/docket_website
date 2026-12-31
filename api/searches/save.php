<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$name = in_str('name', 80);
if (mb_strlen($name) < 2) { json_fail('Give this search a name.', 422, ['name' => 'Name required.']); }
$q = in_str('q', 100); $cat = in_int('category'); $skill = in_str('skill', 60);
$bt = in_str('budgetType', 10); $bt = in_array($bt, ['fixed', 'hourly'], true) ? $bt : null;
$exp = in_str('experience', 20); $exp = in_array($exp, ['Entry', 'Intermediate', 'Expert'], true) ? $exp : null;
$min = in('minBudget') !== null && in('minBudget') !== '' ? max(0, (float) in('minBudget')) : null;
$max = in('maxBudget') !== null && in('maxBudget') !== '' ? max(0, (float) in('maxBudget')) : null;
if ($cat && !db_val('SELECT 1 FROM categories WHERE id = ?', [$cat])) { $cat = 0; }
if ($q === '' && !$cat && $skill === '' && !$bt && !$exp && $min === null && $max === null) { json_fail('Pick at least one filter or keyword before saving a search.', 422); }
if ((int) db_val('SELECT COUNT(*) FROM saved_searches WHERE user_id = ?', [$u['id']]) >= 10) { json_fail('You can keep up to 10 saved searches. Delete one first.', 409); }
$id = db_insert('INSERT INTO saved_searches (user_id, name, q, category_id, skill, budget_type, experience, min_budget, max_budget, alerts_enabled, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
    [$u['id'], $name, $q ?: null, $cat ?: null, $skill ?: null, $bt, $exp, $min, $max, in('alerts') === null || in_bool('alerts') ? 1 : 0, now()]);
json_ok('Search saved. We will alert you when new matching jobs are posted.', ['id' => $id]);
