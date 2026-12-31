<?php
define('DOCKET', true);
require_once __DIR__ . '/../../includes/api.php';
$u = api_boot(['method' => 'POST']);
$cur = (string) in('current', ''); $new = (string) in('newpass', '');
if (!password_verify($cur, $u['password_hash'])) { json_fail('Your current password is incorrect.', 422, ['current' => 'Your current password is incorrect.']); }
if ($p = password_problem($new)) { json_fail($p, 422, ['newpass' => $p]); }
if (hash_equals($cur, $new)) { json_fail('Choose a password different from the current one.', 422, ['newpass' => 'New password must be different.']); }
db_exec('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), now(), $u['id']]);
session_regenerate_id(true);
json_ok('Password updated.');
