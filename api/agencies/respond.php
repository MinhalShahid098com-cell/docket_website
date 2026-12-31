<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$aid = in_int('agencyId'); $action = in_str('action', 8);
$m = db_row("SELECT am.*, a.name, a.owner_id, a.status AS astatus FROM agency_members am JOIN agencies a ON a.id = am.agency_id WHERE am.agency_id = ? AND am.user_id = ? AND am.status = 'invited'", [$aid, $u['id']]);
if (!$m || $m['astatus'] !== 'active') { json_fail('Invitation not found.', 404); }
if ($action === 'decline') { db_exec('DELETE FROM agency_members WHERE agency_id = ? AND user_id = ?', [$aid, $u['id']]); notify((int) $m['owner_id'], 'agency_declined', $u['name'] . ' declined to join "' . $m['name'] . '".', 'pages/agency.php'); json_ok('Invitation declined.'); }
if ($action !== 'accept') { json_fail('Unknown action.', 422); }
if (db_val("SELECT 1 FROM agency_members WHERE user_id = ? AND status = 'active'", [$u['id']])) { json_fail('You already belong to an agency. Leave it first.', 409); }
db_exec("UPDATE agency_members SET status = 'active', joined_at = ? WHERE agency_id = ? AND user_id = ?", [now(), $aid, $u['id']]);
notify((int) $m['owner_id'], 'agency_joined', $u['name'] . ' joined "' . $m['name'] . '".', 'pages/agency.php');
json_ok('Welcome to ' . $m['name'] . '!');
