<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
$type = in_str('targetType', 10); $tid = in_int('targetId');
if (!in_array($type, ['user', 'job', 'message', 'other'], true)) { json_fail('Invalid report.', 422); }
if ($type === 'job' && !db_val('SELECT 1 FROM jobs WHERE id = ?', [$tid])) { json_fail('Job not found.', 404); }
if ($type === 'user' && !db_val('SELECT 1 FROM users WHERE id = ?', [$tid])) { json_fail('User not found.', 404); }
$reason = in_str('reason', 100);
if ($reason === '') { json_fail('Pick a reason for the report.', 422); }
if (db_val("SELECT 1 FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ? AND status = 'open'", [$u['id'], $type, $tid])) { json_fail('You already reported this. We are looking into it.', 409); }
db_insert('INSERT INTO reports (reporter_id, target_type, target_id, reason, details, created_at) VALUES (?,?,?,?,?,?)', [$u['id'], $type, $tid ?: null, $reason, in_text('details', 2000) ?: null, now()]);
json_ok('Thanks — our team will review this report.');
