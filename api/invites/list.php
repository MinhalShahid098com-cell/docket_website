<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'GET', 'roles' => ['client', 'freelancer']]);
if ($u['role'] === 'freelancer') {
    $rows = db_all("SELECT i.*, j.title, j.status AS job_status, j.budget_type, j.budget_max, up.company, c.name AS client_name FROM job_invites i
        JOIN jobs j ON j.id = i.job_id JOIN users c ON c.id = i.client_id LEFT JOIN user_profiles up ON up.user_id = c.id
        WHERE i.freelancer_id = ? AND i.status <> 'cancelled' ORDER BY FIELD(i.status,'pending','applied','declined'), i.created_at DESC LIMIT 100", [$u['id']]);
    json_ok('OK', ['role' => 'freelancer', 'invites' => array_map(fn($r) => [
        'id' => (int) $r['id'], 'jobId' => (int) $r['job_id'], 'jobTitle' => $r['title'], 'jobStatus' => $r['job_status'], 'budget' => D_money_label($r),
        'client' => $r['company'] ?: $r['client_name'], 'clientId' => (int) $r['client_id'], 'message' => $r['message'], 'status' => $r['status'], 'createdAt' => iso($r['created_at']),
    ], $rows)]);
}
$rows = db_all("SELECT i.*, j.title, f.name AS fname, f.id AS fid FROM job_invites i JOIN jobs j ON j.id = i.job_id JOIN users f ON f.id = i.freelancer_id
    WHERE i.client_id = ? ORDER BY i.created_at DESC LIMIT 100", [$u['id']]);
json_ok('OK', ['role' => 'client', 'invites' => array_map(fn($r) => [
    'id' => (int) $r['id'], 'jobId' => (int) $r['job_id'], 'jobTitle' => $r['title'], 'freelancerId' => (int) $r['fid'], 'freelancer' => $r['fname'],
    'message' => $r['message'], 'status' => $r['status'], 'createdAt' => iso($r['created_at']),
], $rows)]);

function D_money_label(array $r): string { return fmt_money($r['budget_max']) . ($r['budget_type'] === 'hourly' ? '/hr' : ' fixed'); }
