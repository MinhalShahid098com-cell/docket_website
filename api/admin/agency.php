<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$g = db_row('SELECT * FROM agencies WHERE id = ?', [in_int('id')]);
if (!$g) { json_fail('Agency not found.', 404); }
$new = $g['status'] === 'active' ? 'suspended' : 'active';
db_exec('UPDATE agencies SET status = ?, updated_at = ? WHERE id = ?', [$new, now(), $g['id']]);
log_admin($new === 'suspended' ? 'suspend_agency' : 'activate_agency', 'agency', (int) $g['id'], $g['name']);
json_ok($new === 'suspended' ? 'Agency suspended.' : 'Agency reactivated.');
