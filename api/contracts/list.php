<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$where = '(c.client_id = ? OR ' . CONTRACT_FREELANCER_SQL . ')'; $p = [$u['id'], $u['id'], $u['id']];
if (($st = in_str('status', 12)) !== '' && in_array($st, ['draft', 'active', 'paused', 'completed', 'cancelled', 'disputed'], true)) { $where .= ' AND c.status = ?'; $p[] = $st; }
$rows = db_all("SELECT c.*, j.title AS job_title FROM contracts c JOIN jobs j ON j.id = c.job_id WHERE $where ORDER BY c.created_at DESC, c.id DESC LIMIT 200", $p);
json_ok('OK', ['contracts' => array_map(function ($c) use ($u) {
    $otherId = (int) ($u['id'] == $c['client_id'] ? $c['freelancer_id'] : $c['client_id']);
    return [
        'id' => (int) $c['id'], 'jobId' => (int) $c['job_id'], 'jobTitle' => $c['job_title'], 'type' => $c['type'], 'totalAmount' => (float) $c['total_amount'],
        'status' => $c['status'], 'startDate' => $c['start_date'], 'endDate' => $c['end_date'], 'other' => user_mini($otherId), 'createdAt' => iso($c['created_at']),
    ];
}, $rows)]);
