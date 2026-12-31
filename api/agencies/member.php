<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$uid = (int) $u['id']; $action = in_str('action', 8); $target = in_int('userId');
$ag = user_agency($uid);
if (!$ag) { json_fail('You are not in an agency.', 404); }
$aid = (int) $ag['id'];
if ($action === 'leave') {
    if ($ag['my_role'] === 'owner') { json_fail('Owners cannot leave. Delete the agency instead.', 409); }
    db_exec('DELETE FROM agency_members WHERE agency_id = ? AND user_id = ?', [$aid, $uid]);
    notify((int) $ag['owner_id'], 'agency_left', $u['name'] . ' left "' . $ag['name'] . '".', 'pages/agency.php');
    json_ok('You left the agency.');
}
if ($ag['my_role'] !== 'owner') { json_fail('Only the owner can manage members.', 403); }
$m = db_row("SELECT * FROM agency_members WHERE agency_id = ? AND user_id = ? AND role = 'member'", [$aid, $target]);
if (!$m) { json_fail('Member not found.', 404); }
if ($action === 'remove') {
    db_exec('DELETE FROM agency_members WHERE agency_id = ? AND user_id = ?', [$aid, $target]);
    notify($target, 'agency_removed', 'You were removed from the agency "' . $ag['name'] . '".', 'pages/agency.php');
    json_ok('Member removed.');
}
if ($action === 'share') {
    $share = round((float) in('share', 0), 2);
    if ($share < 0 || $share > 90) { json_fail('A share must be between 0% and 90%.', 422); }
    if (agency_active_share($aid, $target) + $share > 90) { json_fail('Member shares cannot add up to more than 90%.', 422); }
    db_exec('UPDATE agency_members SET share_percent = ? WHERE agency_id = ? AND user_id = ?', [$share, $aid, $target]);
    notify($target, 'agency_share', 'Your revenue share in "' . $ag['name'] . '" is now ' . $share . '% (applies to future payments).', 'pages/agency.php');
    json_ok('Share updated.');
}
json_fail('Unknown action.', 422);
