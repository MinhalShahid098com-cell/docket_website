<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$e = db_row('SELECT * FROM time_entries WHERE id = ?', [in_int('id')]);
if (!$e) { json_fail('Entry not found.', 404); }
$c = load_time_contract($u, (int) $e['contract_id'], 'freelancer');
if ((int) $e['user_id'] !== (int) $u['id'] && (int) $c['freelancer_id'] !== (int) $u['id']) { json_fail('You can only remove your own entries.', 403); }
if (!sheet_editable(timesheet_for((int) $c['id'], week_start($e['work_date'])))) { json_fail('That week is already submitted and locked.', 409); }
db_exec('DELETE FROM time_entries WHERE id = ?', [$e['id']]);
json_ok('Entry removed.');
