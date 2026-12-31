<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$a = api_boot(['method' => 'POST', 'roles' => ['admin']]);
$id = in_int('id'); $action = in_str('action', 15);
$t = db_row('SELECT * FROM users WHERE id = ?', [$id]);
if (!$t) { json_fail('User not found.', 404); }
if ((int) $t['id'] === (int) $a['id'] && in_array($action, ['suspend', 'delete', 'role'], true)) { json_fail('You cannot do that to your own account.', 409); }
if ($t['role'] === 'admin' && in_array($action, ['suspend', 'delete', 'role'], true)) { json_fail('Admin accounts must be changed directly in the database.', 403); }

switch ($action) {
    case 'suspend':
        db_exec("UPDATE users SET status = 'suspended', updated_at = ? WHERE id = ?", [now(), $id]);
        log_admin('suspend_user', 'user', $id, $t['email']);
        json_ok('User suspended.', ['status' => 'suspended']);
    case 'activate':
        db_exec("UPDATE users SET status = 'active', updated_at = ? WHERE id = ?", [now(), $id]);
        log_admin('activate_user', 'user', $id, $t['email']);
        json_ok('User reactivated.', ['status' => 'active']);
    case 'verify':
        $new = (int) $t['id_verified'] ? 0 : 1;
        db_exec('UPDATE users SET id_verified = ?, updated_at = ? WHERE id = ?', [$new, now(), $id]);
        log_admin($new ? 'verify_user' : 'unverify_user', 'user', $id, $t['email']);
        if ($new) { notify($id, 'verified', 'Your identity has been verified. A verified badge now shows on your profile.', 'pages/profile.php'); }
        json_ok($new ? 'User marked ID-verified.' : 'Verification removed.', ['idVerified' => (bool) $new]);
    case 'role':
        $role = in_str('role', 12);
        if (!in_array($role, ['client', 'freelancer'], true)) { json_fail('Invalid role.', 422); }
        if ($role === $t['role']) { json_fail('User already has that role.', 409); }
        if (db_val("SELECT 1 FROM contracts WHERE (client_id = ? OR freelancer_id = ?) AND status IN ('active','paused','disputed')", [$id, $id])) { json_fail('This user has active contracts; role cannot change.', 409); }
        db_exec('UPDATE users SET role = ?, onboarded = 0, updated_at = ? WHERE id = ?', [$role, now(), $id]);
        log_admin('change_role', 'user', $id, $t['role'] . ' → ' . $role);
        json_ok('Role changed to ' . $role . '. They will redo onboarding at next login.', ['role' => $role]);
    case 'delete':
        if (db_val("SELECT 1 FROM contracts WHERE (client_id = ? OR freelancer_id = ?) AND status IN ('active','paused','disputed')", [$id, $id])) { json_fail('This user has active contracts. Suspend them instead.', 409); }
        foreach (db_all('SELECT id FROM files WHERE user_id = ?', [$id]) as $f) { delete_file_row((int) $f['id']); }
        db_exec('DELETE FROM users WHERE id = ?', [$id]);
        log_admin('delete_user', 'user', $id, $t['email']);
        json_ok('User deleted.');
    default: json_fail('Unknown action.', 422);
}
