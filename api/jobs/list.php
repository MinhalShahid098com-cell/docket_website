<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);

$where = []; $p = [];
$mine = in_bool('mine'); $saved = in_bool('saved');

if ($mine) {
    if ($u['role'] !== 'client') { json_fail('Only clients have posted jobs.', 403); }
    $where[] = 'j.client_id = ?'; $p[] = $u['id'];
    $where[] = "j.status <> 'removed'";
    if (($st = in_str('status', 20)) !== '' && in_array($st, ['draft', 'pending', 'open', 'in_progress', 'completed', 'closed'], true)) { $where[] = 'j.status = ?'; $p[] = $st; }
} elseif ($saved) {
    $where[] = 'EXISTS (SELECT 1 FROM saved_jobs sj WHERE sj.job_id = j.id AND sj.user_id = ?)'; $p[] = $u['id'];
    $where[] = "j.status NOT IN ('draft','removed','pending')";
} else {
    $where[] = "j.status = 'open'";
    if ($u['role'] === 'client') { $where[] = 'j.client_id <> ?'; $p[] = $u['id']; }
}

if (($q = in_str('q', 100)) !== '') {
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    $where[] = '(j.title LIKE ? OR j.description LIKE ? OR EXISTS (SELECT 1 FROM job_skills js JOIN skills s ON s.id = js.skill_id WHERE js.job_id = j.id AND s.name LIKE ?))';
    array_push($p, $like, $like, $like);
}
if (($cid = in_int('category')) > 0)           { $where[] = 'j.category_id = ?'; $p[] = $cid; }
if (($sk = in_str('skill', 60)) !== '')         { $where[] = 'EXISTS (SELECT 1 FROM job_skills js JOIN skills s ON s.id = js.skill_id WHERE js.job_id = j.id AND s.name = ?)'; $p[] = $sk; }
if (in_array(in_str('budgetType', 10), ['fixed', 'hourly'], true)) { $where[] = 'j.budget_type = ?'; $p[] = in_str('budgetType', 10); }
if (in_array(in_str('experience', 20), ['Entry', 'Intermediate', 'Expert'], true)) { $where[] = 'j.experience_level = ?'; $p[] = in_str('experience', 20); }
if (in('minBudget') !== null && in('minBudget') !== '') { $where[] = 'j.budget_max >= ?'; $p[] = (float) in('minBudget'); }
if (in('maxBudget') !== null && in('maxBudget') !== '') { $where[] = 'j.budget_min <= ?'; $p[] = (float) in('maxBudget'); }

$sort = in_str('sort', 20, 'newest');
$order = ['newest' => 'j.featured DESC, j.created_at DESC, j.id DESC', 'budget-high' => 'j.budget_max DESC', 'budget-low' => 'j.budget_max ASC', 'proposals' => 'proposals_count DESC'][$sort] ?? 'j.created_at DESC';
if ($mine || $saved) { $order = 'j.created_at DESC, j.id DESC'; }

$perPage = min(30, max(1, in_int('perPage', PER_PAGE)));
$page = max(1, in_int('page', 1));
$sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$total = (int) db_val("SELECT COUNT(*) FROM jobs j $sqlWhere", $p);
$rows = db_all(JOB_SELECT . " $sqlWhere ORDER BY $order LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $p);
json_ok('OK', ['jobs' => shape_jobs($rows, $u), 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'pages' => max(1, (int) ceil($total / $perPage))]);
