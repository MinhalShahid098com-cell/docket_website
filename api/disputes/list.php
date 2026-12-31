<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
$rows = db_all("SELECT d.*, j.title AS job_title FROM disputes d JOIN contracts c ON c.id = d.contract_id JOIN jobs j ON j.id = c.job_id
    WHERE c.client_id = ? OR c.freelancer_id = ? ORDER BY d.created_at DESC", [$u['id'], $u['id']]);
json_ok('OK', ['disputes' => array_map(fn($d) => ['id' => (int) $d['id'], 'jobTitle' => $d['job_title'], 'status' => $d['status'], 'createdAt' => iso($d['created_at'])], $rows)]);
