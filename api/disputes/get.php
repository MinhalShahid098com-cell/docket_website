<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET']);
$d = db_row('SELECT d.*, j.title AS job_title FROM disputes d JOIN contracts c ON c.id = d.contract_id JOIN jobs j ON j.id = c.job_id WHERE d.id = ?', [in_int('id')]);
if (!$d || !contract_row_for((int) $d['contract_id'], $u)) { json_fail('Dispute not found.', 404); }
$c = db_row('SELECT id, total_amount, status FROM contracts WHERE id = ?', [$d['contract_id']]);
json_ok('OK', ['dispute' => [
    'id' => (int) $d['id'], 'jobTitle' => $d['job_title'], 'reason' => $d['reason'], 'status' => $d['status'], 'resolution' => $d['resolution'],
    'openedBy' => user_mini((int) $d['opened_by']), 'createdAt' => iso($d['created_at']),
    'contract' => ['id' => (int) $c['id'], 'totalAmount' => (float) $c['total_amount'], 'status' => $c['status']],
]]);
