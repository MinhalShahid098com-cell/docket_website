<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$id = in_int('id');
$s = db_row('SELECT * FROM saved_searches WHERE id = ? AND user_id = ?', [$id, $u['id']]);
if (!$s) { json_fail('Saved search not found.', 404); }
if (in_bool('delete')) { db_exec('DELETE FROM saved_searches WHERE id = ?', [$id]); json_ok('Saved search deleted.'); }
db_exec('UPDATE saved_searches SET alerts_enabled = ? WHERE id = ?', [in_bool('alerts') ? 1 : 0, $id]);
json_ok(in_bool('alerts') ? 'Alerts turned on.' : 'Alerts turned off.');
