<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST', 'roles' => ['freelancer']]);
$ag = db_row("SELECT * FROM agencies WHERE owner_id = ? AND status = 'active'", [$u['id']]);
if (!$ag) { json_fail('Only an agency owner can invite members.', 403); }
$email = mb_strtolower(in_str('email', 190)); $share = round((float) in('share', 0), 2);
$t = $email !== '' ? db_row("SELECT id, name, status FROM users WHERE email = ? AND role = 'freelancer'", [$email]) : db_row("SELECT id, name, status FROM users WHERE id = ? AND role = 'freelancer'", [in_int('freelancerId')]);
if (!$t || $t['status'] !== 'active') { json_fail('No active freelancer found with that email. They need a Docket freelancer account first.', 404, ['email' => 'Freelancer not found.']); }
if ((int) $t['id'] === (int) $u['id']) { json_fail('You are already the owner.', 409); }
if ($share < 0 || $share > 90) { json_fail('A member share must be between 0% and 90%.', 422, ['share' => 'Enter 0–90.']); }
if (agency_active_share((int) $ag['id']) + $share > 90) { json_fail('Member shares cannot add up to more than 90% — the owner keeps at least 10%.', 422, ['share' => 'Total would exceed 90%.']); }
$ex = db_row('SELECT status FROM agency_members WHERE agency_id = ? AND user_id = ?', [$ag['id'], $t['id']]);
if ($ex) { json_fail($ex['status'] === 'active' ? 'They are already on your team.' : 'They already have a pending invitation.', 409); }
if ((int) db_val("SELECT COUNT(*) FROM agency_members WHERE agency_id = ?", [$ag['id']]) >= 15) { json_fail('Agencies can have up to 15 people.', 409); }
db_exec("INSERT INTO agency_members (agency_id, user_id, role, status, share_percent, invited_by, created_at) VALUES (?,?,'member','invited',?,?,?)", [$ag['id'], $t['id'], $share, $u['id'], now()]);
notify((int) $t['id'], 'agency_invite', $u['name'] . ' invited you to join the agency "' . $ag['name'] . '".', 'pages/agency.php');
json_ok('Invitation sent to ' . explode(' ', $t['name'])[0] . '.');
