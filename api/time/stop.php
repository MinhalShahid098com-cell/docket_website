<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$e = db_row('SELECT * FROM time_entries WHERE user_id = ? AND ended_at IS NULL LIMIT 1', [$u['id']]);
if (!$e) { json_fail('You have no running timer.', 409); }
if (in_str('description', 255) !== '') { db_exec('UPDATE time_entries SET description = ? WHERE id = ?', [in_str('description', 255), $e['id']]); $e['description'] = in_str('description', 255); }
$min = stop_entry($e);
if ($min === 0) { json_fail('That time was not saved because the weekly hour limit for this contract has been reached.', 409); }
json_ok('Timer stopped — ' . fmt_hours($min) . ' h logged.', ['minutes' => $min]);
