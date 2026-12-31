<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
if ($u['role'] === 'admin') { json_fail('Admin accounts cannot be deleted here.', 403); }
if (!password_verify((string) in('password', ''), $u['password_hash'])) { json_fail('Password is incorrect.', 422, ['password' => 'Password is incorrect.']); }
$active = (int) db_val("SELECT COUNT(*) FROM contracts WHERE (client_id = ? OR freelancer_id = ?) AND status IN ('active','paused','disputed')", [$u['id'], $u['id']]);
if ($active > 0) { json_fail('You still have active contracts. Finish or end them before deleting your account.', 409); }
$uid = (int) $u['id'];
foreach (db_all('SELECT id FROM files WHERE user_id = ?', [$uid]) as $f) { delete_file_row((int) $f['id']); }
db_exec('DELETE FROM users WHERE id = ?', [$uid]);
logout_user();
json_ok('Your account has been deleted.', ['redirect' => url('index.php')]);
