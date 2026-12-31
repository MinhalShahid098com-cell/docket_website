<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$id = in_int('id'); $action = in_str('action', 10);
$r = db_row('SELECT * FROM reports WHERE id = ?', [$id]);
if (!$r) { json_fail('Report not found.', 404); }
if ($r['status'] !== 'open') { json_fail('This report was already handled.', 409); }
if (!in_array($action, ['resolve', 'reject'], true)) { json_fail('Unknown action.', 422); }
$status = $action === 'resolve' ? 'resolved' : 'rejected';
$note = in_str('resolution', 500);
if ($action === 'resolve' && in_bool('takeAction')) {
    if ($r['target_type'] === 'job' && $r['target_id']) { db_exec("UPDATE jobs SET status = 'removed', updated_at = ? WHERE id = ? AND status <> 'completed'", [now(), $r['target_id']]); $note = trim($note . ' (job removed)'); }
    if ($r['target_type'] === 'user' && $r['target_id']) { db_exec("UPDATE users SET status = 'suspended', updated_at = ? WHERE id = ? AND role <> 'admin'", [now(), $r['target_id']]); $note = trim($note . ' (user suspended)'); }
}
db_exec('UPDATE reports SET status = ?, resolution = ?, resolved_by = ?, resolved_at = ? WHERE id = ?', [$status, $note ?: null, $a['id'], now(), $id]);
notify((int) $r['reporter_id'], 'report_update', 'Your report was reviewed: ' . $status . '.', 'pages/dashboard.php');
log_admin($action . '_report', 'report', $id, $r['target_type'] . '#' . $r['target_id']);
json_ok($status === 'resolved' ? 'Report resolved.' : 'Report rejected.', ['status' => $status]);
