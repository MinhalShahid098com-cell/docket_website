<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['freelancer']]);
$rows = db_all('SELECT s.*, c.name AS category_name FROM saved_searches s LEFT JOIN categories c ON c.id = s.category_id WHERE s.user_id = ? ORDER BY s.id DESC', [$u['id']]);
json_ok('OK', ['searches' => array_map(fn($s) => [
    'id' => (int) $s['id'], 'name' => $s['name'], 'q' => $s['q'], 'categoryId' => $s['category_id'] ? (int) $s['category_id'] : null, 'category' => $s['category_name'],
    'skill' => $s['skill'], 'budgetType' => $s['budget_type'], 'experience' => $s['experience'],
    'minBudget' => $s['min_budget'] !== null ? (float) $s['min_budget'] : null, 'maxBudget' => $s['max_budget'] !== null ? (float) $s['max_budget'] : null,
    'alerts' => (bool) $s['alerts_enabled'], 'lastAlertAt' => iso($s['last_alert_at']), 'createdAt' => iso($s['created_at']),
], $rows)]);
