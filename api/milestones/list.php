<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
$where = '(c.client_id = ? OR ' . CONTRACT_FREELANCER_SQL . ')'; $p = [$u['id'], $u['id'], $u['id']];
if (($st = in_str('status', 20)) !== '' && in_array($st, ['pending', 'funded', 'in_progress', 'submitted', 'revision_requested', 'approved', 'released', 'cancelled'], true)) { $where .= ' AND m.status = ?'; $p[] = $st; }
$rows = db_all("SELECT m.*, c.client_id, c.freelancer_id, c.status AS contract_status, j.title AS job_title
    FROM contract_milestones m JOIN contracts c ON c.id = m.contract_id JOIN jobs j ON j.id = c.job_id
    WHERE $where ORDER BY FIELD(m.status,'submitted','revision_requested','in_progress','funded','approved','pending','released','cancelled'), m.due_date IS NULL, m.due_date ASC, m.id DESC LIMIT 300", $p);
json_ok('OK', ['milestones' => array_map(function ($m) {
    $s = shape_milestone($m); $s['jobTitle'] = $m['job_title']; $s['contractStatus'] = $m['contract_status'];
    $s['clientId'] = (int) $m['client_id']; $s['freelancerId'] = (int) $m['freelancer_id']; return $s;
}, $rows)]);
