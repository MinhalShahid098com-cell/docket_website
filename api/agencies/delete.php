<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$ag = db_row('SELECT * FROM agencies WHERE owner_id = ?', [$u['id']]);
if (!$ag) { json_fail('You do not own an agency.', 404); }
if (db_val("SELECT 1 FROM contracts WHERE agency_id = ? AND status IN ('active','paused','disputed')", [$ag['id']])) { json_fail('The agency still has active contracts. Finish them first.', 409); }
foreach (db_all("SELECT user_id FROM agency_members WHERE agency_id = ? AND role = 'member'", [$ag['id']]) as $m) { notify((int) $m['user_id'], 'agency_removed', 'The agency "' . $ag['name'] . '" was closed by its owner.', 'pages/agency.php'); }
db_exec('DELETE FROM agencies WHERE id = ?', [$ag['id']]);
json_ok('Agency deleted.');
