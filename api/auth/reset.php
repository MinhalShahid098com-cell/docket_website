<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
api_boot(['method' => 'POST', 'auth' => false]);

$token = in_str('token', 128);
$pass  = (string) in('password', '');
$pass2 = (string) in('password2', '');
if ($p = password_problem($pass)) { json_fail($p, 422, ['password' => $p]); }
if ($pass !== $pass2) { json_fail('Passwords do not match.', 422, ['password2' => 'Passwords do not match.']); }

$row = db_row('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), now()]);
if (!$row) { json_fail('This reset link is invalid or has expired. Please request a new one.', 400); }

db()->beginTransaction();
db_exec('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), now(), $row['user_id']]);
db_exec('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [now(), $row['user_id']]);
db()->commit();
json_ok('Password updated. You can log in now.', ['redirect' => url('login.php')]);
